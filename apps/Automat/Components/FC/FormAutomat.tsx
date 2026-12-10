import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import AutomatRuleList from './AutomatRuleList';
import {
  type RuleItem, type RuleKind, type AutomatExample,
  EXAMPLES, EVALUATORS, ACTIONS, parseRuleList, serializeRuleList, summarizeItem,
} from './AutomatCatalog';

export interface FormAutomatProps extends FormProps {}

const componentName = 'FormAutomat'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/** Human readable name of a record model (model class), e.g. "Deals > Deal". */
const recordModelLabel = (form: any, model: string): string => {
  if (!model) return '';
  return form?.description?.inputs?.model?.enumValues?.[model] ?? String(model).split('\\').pop();
}

const describeTrigger = (trigger: string, recordModel: string): string => {
  if (trigger == 'onModelAfterUpdate') {
    return recordModel
      ? t('an existing record of model') + ' "' + recordModel + '" ' + t('is saved')
      : t('an existing record of any model is saved');
  }
  return trigger || '?';
}

/** Plain-language WHEN / IF / THEN overview of an automat. */
const RuleSummary = (props: { trigger: string, recordModel: string, conditions: Array<RuleItem>, actions: Array<RuleItem> }) => {
  const line = (label: string, badgeClass: string, content: any) => <div className='flex gap-2 items-start'>
    <span className={'badge ' + badgeClass + ' shrink-0 w-[5em] justify-center'}>{label}</span>
    <div className='grow'>{content}</div>
  </div>;

  const list = (kind: RuleKind, items: Array<RuleItem>, joiner: string) => items.map((item, i) => <div key={i}>
    {i > 0 ? <span className='text-gray-500 text-sm'>{joiner} </span> : null}
    {summarizeItem(kind, item, t)}
  </div>);

  return <div className='flex flex-col gap-2'>
    {line(t('WHEN'), 'badge-secondary', describeTrigger(props.trigger, props.recordModel))}
    {line(t('IF'), 'badge-info', props.conditions.length == 0
      ? <i className='text-gray-500'>{t('always (no conditions)')}</i>
      : list('condition', props.conditions, t('and'))
    )}
    {line(t('THEN'), 'badge-violet', props.actions.length == 0
      ? <i className='text-gray-500'>{t('nothing (no actions)')}</i>
      : list('action', props.actions, t('then'))
    )}
  </div>;
}

/** Raw JSON editor, for advanced users and custom classes. */
const JsonEditor = (props: { field: string }) => {
  return <details className='mt-4'>
    <summary className='cursor-pointer text-sm text-gray-500'>{t('Edit as JSON (advanced)')}</summary>
    <div className='mt-2'>
      <Input field={props.field} />
    </div>
  </details>;
}

/** TabDefault */
const TabDefault = (props: FormAutomatProps) => {
  const form = React.useContext(FormMetaContext);
  const trigger: string = useRecordField('trigger', 'onModelAfterUpdate');
  const model: string = useRecordField('model', '');
  const conditions = parseRuleList(useRecordField('conditions'));
  const actions = parseRuleList(useRecordField('actions'));

  return <div className='flex flex-col gap-2'>
    <Input field='name' renderOnlyInputField customInputProps={{cssClass: 'text-[2em] border border-primary p-1 shadow rounded'}} />
    <div className='alert alert-info'>
      {t('An automat changes records automatically, right after they are saved. It works in three steps:')}
      <b> {t('WHEN')}</b> {t('something happens (trigger),')}
      <b> {t('IF')}</b> {t('all conditions are met,')}
      <b> {t('THEN')}</b> {t('the actions are executed.')}
      {' '}{t('See the "How it works" and "Examples" tabs for details.')}
    </div>
    <div className='flex-dyn gap-2'>
      <div className='flex-2'><Input field='trigger' /></div>
      <div className='flex-2'><Input field='model' /></div>
      <div className='flex-1'><Input field='execution_order' /></div>
    </div>
    {model ? null : <div className='alert alert-warning'>
      {t('No record model is selected, so this automat is evaluated whenever a record of any model (deal, order, task, ...) is saved. Select a record model unless the conditions are generic on purpose.')}
    </div>}
    <Input field='description' />
    <div className='card mt-2'>
      <div className='card-header'>{t('This automat in plain words')}</div>
      <div className='card-body'>
        {conditions.error || actions.error
          ? <div className='alert alert-danger'>{t('Conditions or actions contain invalid JSON. Fix them in the Conditions or Actions tab.')}</div>
          : <RuleSummary trigger={trigger} recordModel={recordModelLabel(form, model)} conditions={conditions.items} actions={actions.items} />
        }
      </div>
    </div>
  </div>;
}

/** TabConditions */
const TabConditions = (props: FormAutomatProps) => {
  return <div className='flex flex-col gap-2'>
    <div className='alert alert-info'>
      {t('Conditions decide whether the actions run for the record that was just saved.')}
      {' '}<b>{t('All conditions must be met')}</b>{' '}
      {t('(they are combined with AND). If you need OR, create a separate automat for each alternative.')}
      {' '}{t('Conditions are checked only for records of the model selected in the "Record model" field on the first tab (or for all records, if no model is selected).')}
    </div>
    <AutomatRuleList kind='condition' field='conditions' />
    <JsonEditor field='conditions' />
  </div>;
}

/** TabActions */
const TabActions = (props: FormAutomatProps) => {
  return <div className='flex flex-col gap-2'>
    <div className='alert alert-info'>
      {t('Actions are executed one after another, from top to bottom, on the record that was just saved. Use the arrows to change their order.')}
      {' '}{t('Changes made by actions are written directly to the database and do not start other automats.')}
    </div>
    <AutomatRuleList kind='action' field='actions' />
    <JsonEditor field='actions' />
  </div>;
}

/** TabExamples */
const TabExamples = (props: FormAutomatProps) => {
  const form = React.useContext(FormMetaContext);
  const conditions = parseRuleList(useRecordField('conditions'));
  const actions = parseRuleList(useRecordField('actions'));
  const [appliedExample, setAppliedExample] = React.useState<string>('');

  const applyExample = (example: AutomatExample) => {
    const hasContent = conditions.items.length > 0 || actions.items.length > 0 || !!conditions.error || !!actions.error;
    if (hasContent && !window.confirm(t('This replaces the current name, description, record model, conditions and actions. Continue?'))) return;

    form.changeRecord({
      name: t(example.name),
      description: t(example.title),
      trigger: 'onModelAfterUpdate',
      model: example.model,
      conditions: serializeRuleList(example.conditions),
      actions: serializeRuleList(example.actions),
    });
    setAppliedExample(example.name);
  };

  return <div className='flex flex-col gap-2'>
    <div className='alert alert-info'>
      {t('Ready-made automats you can use as they are or as a starting point. Click "Use this example" to copy it into this form, then review it and click Save.')}
    </div>
    {appliedExample ? <div className='alert alert-success'>
      {t('Example loaded')}: <b>{t(appliedExample)}</b>. {t('Review the Conditions and Actions tabs, then click Save.')}
    </div> : null}
    {EXAMPLES.map((example) => <div key={example.name} className='card'>
      <div className='card-header flex items-center gap-2'>
        <i className='fas fa-lightbulb' />
        <b>{t(example.title)}</b>
        <div className='grow'></div>
        {form.readonly ? null : <button className='btn btn-add-outline btn-small' onClick={() => applyExample(example)}>
          <span className='icon'><i className='fas fa-copy' /></span>
          <span className='text'>{t('Use this example')}</span>
        </button>}
      </div>
      <div className='card-body flex flex-col gap-2'>
        <div className='text-sm text-gray-500'>{t(example.description)}</div>
        <RuleSummary trigger='onModelAfterUpdate' recordModel={recordModelLabel(form, example.model)} conditions={example.conditions} actions={example.actions} />
      </div>
    </div>)}
  </div>;
}

/** TabHelp */
const TabHelp = (props: FormAutomatProps) => {
  const blockList = (blocks: typeof EVALUATORS) => <table className='table-default dense'>
    <tbody>
      {blocks.map((b) => <tr key={b.className}>
        <td className='whitespace-nowrap'><i className={b.icon + ' mr-2'} /><b>{t(b.title)}</b></td>
        <td>{t(b.description)}</td>
      </tr>)}
    </tbody>
  </table>;

  return <div className='flex flex-col gap-4'>
    <div className='card'>
      <div className='card-header'>{t('How an automat is evaluated')}</div>
      <div className='card-body'>
        <ol className='list-decimal ml-6 flex flex-col gap-1'>
          <li>
            <b>{t('Trigger')}</b> - {t('an existing record (deal, order, task, ...) is saved. Creating or deleting a record does not start automats.')}
          </li>
          <li>
            <b>{t('Record model')}</b> - {t('only automats for the model of the saved record (e.g. Deals > Deal) and automats without a record model are taken.')}
          </li>
          <li>
            <b>{t('Order')}</b> - {t('these automats are evaluated one by one, from the lowest to the highest "Execution order".')}
          </li>
          <li>
            <b>{t('Conditions')}</b> - {t('each condition is checked against the saved record. All of them must be met. An automat without conditions matches every saved record.')}
          </li>
          <li>
            <b>{t('Actions')}</b> - {t('if the conditions are met, the actions are executed from top to bottom on the saved record.')}
          </li>
        </ol>
      </div>
    </div>

    <div className='card'>
      <div className='card-header'>{t('Available conditions')}</div>
      <div className='card-body'>{blockList(EVALUATORS)}</div>
    </div>

    <div className='card'>
      <div className='card-header'>{t('Available actions')}</div>
      <div className='card-body'>{blockList(ACTIONS)}</div>
    </div>

    <div className='card'>
      <div className='card-header'>{t('Tips')}</div>
      <div className='card-body'>
        <ul className='list-disc ml-6 flex flex-col gap-1'>
          <li>{t('Fields are database column names, e.g. is_closed, price_excl_vat or id_workflow_step. You find them as column names in the table views of the given app.')}</li>
          <li>{t('Yes / no fields store 1 (yes) and 0 (no).')}</li>
          <li>{t('Workflow step tags (e.g. deal-won, order-paid) are defined for each step in Settings > Workflows.')}</li>
          <li>{t('Select a record model on the first tab. Without it, the automat is evaluated for every saved record, so its conditions must make sure it matches only the records you want.')}</li>
          <li>{t('If a condition or action fails (e.g. the field does not exist), the automat is silently skipped. Use the "Write a message to the log" action to test that your automat fires.')}</li>
          <li>{t('Other apps can provide their own conditions and actions. Add them with the "Custom class" button.')}</li>
        </ul>
      </div>
    </div>
  </div>;
}

/** FormAutomat */
const FormAutomat = (props: FormAutomatProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Automat'}
    urlSlug='automats'
    endpointParams={{}}
    title={{field: 'name', sub: T.translate('Automat')}}
    tabs={{
      default: {title: <b>{T.translate('Automat')}</b>, icon: 'fas fa-robot', content: () => <TabDefault {...props} />},
      conditions: {title: T.translate('Conditions'), icon: 'fas fa-filter', content: () => <TabConditions {...props} />},
      actions: {title: T.translate('Actions'), icon: 'fas fa-bolt', content: () => <TabActions {...props} />},
      examples: {title: T.translate('Examples'), icon: 'fas fa-lightbulb', content: () => <TabExamples {...props} />},
      help: {title: T.translate('How it works'), icon: 'fas fa-circle-question', content: () => <TabHelp {...props} />},
    }}
    {...props}
  ></Form>;
}

export default FormAutomat;
