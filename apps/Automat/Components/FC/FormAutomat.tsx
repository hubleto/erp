import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import request from '@hubleto/react-ui/core/Request';
import { type FormProps, type FormMeta } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import ConditionsEditor from './ConditionsEditor';
import ActionsEditor from './ActionsEditor';
import RuleSummary, { recordModelLabel, isAutomatEnabled } from './RuleSummary';
import { type AutomatExample, type ActionDefinition } from './Interfaces';
import {
  EVALUATORS, TRIGGER_ON_MODEL_AFTER_UPDATE,
  findTrigger, parseRuleList, serializeRuleList,
} from './Catalog';
import { useAutomatActions } from './Hooks/useAutomatActions';
import { useAutomatTriggers } from './Hooks/useAutomatTriggers';
import TriggerPicker from './TriggerPicker';
import TableLogs from './TableLogs';

export interface FormAutomatProps extends FormProps {}

const componentName = 'FormAutomat'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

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
  const trigger: string = useRecordField('trigger', TRIGGER_ON_MODEL_AFTER_UPDATE);
  const model: string = useRecordField('model', '');
  const isEnabled = isAutomatEnabled(useRecordField('is_enabled', true));
  const conditions = parseRuleList(useRecordField('conditions'));
  const actions = parseRuleList(useRecordField('actions'));

  return <div className='flex flex-col gap-2'>
    {form.permissions?.canUpdate === false ? <div className='alert alert-warning'>
      <i className='fas fa-lock mr-2' />{t('Only administrators can create, modify and delete automats.')}
    </div> : null}
    <Input field='name' renderOnlyInputField customInputProps={{cssClass: 'text-[2em] border border-primary p-1 shadow rounded'}} />
    <Input field='is_enabled' />
    <div className='alert alert-info'>
      {t('An automat does something automatically when an event happens. It works in three steps:')}
      <b> {t('WHEN')}</b> {t('something happens (trigger),')}
      <b> {t('IF')}</b> {t('all conditions are met,')}
      <b> {t('THEN')}</b> {t('the actions are executed.')}
      {' '}{t('See the "How it works" and "Examples" tabs for details.')}
    </div>
    <TriggerPicker />
    <div className='flex-dyn gap-2'>
      <div className='flex-3'><Input field='description' /></div>
      <div className='flex-1'><Input field='execution_order' /></div>
    </div>
    <div className='card mt-2'>
      <div className='card-header'>{t('This automat in plain words')}</div>
      <div className='card-body'>
        {conditions.error || actions.error
          ? <div className='alert alert-danger'>{t('Conditions or actions contain invalid JSON. Fix them in the Conditions or Actions tab.')}</div>
          : <RuleSummary
            enabled={isEnabled}
            trigger={trigger}
            recordModel={recordModelLabel(form?.description?.inputs?.model?.enumValues, model)}
            conditions={conditions.items}
            actions={actions.items}
          />
        }
      </div>
    </div>
  </div>;
}

/** TabConditions */
const TabConditions = (props: FormAutomatProps) => {
  const trigger: string = useRecordField('trigger', TRIGGER_ON_MODEL_AFTER_UPDATE);
  const model: string = useRecordField('model', '');
  const triggersState = useAutomatTriggers();
  const definition = findTrigger(trigger);

  return <div className='flex flex-col gap-2'>
    <div className='alert alert-info'>
      {t('Conditions decide whether the actions run when the trigger happens. They usually check fields of "the saved record" passed by the trigger.')}
      {' '}<b>{t('All conditions must be met')}</b>{' '}
      {t('(they are combined with AND). If you need OR, create a separate automat for each alternative.')}
    </div>

    {triggersState.loading ? <div className='text-sm text-gray-500'><i className='fas fa-spinner fa-spin mr-2' />{t('Loading triggers...')}</div> : null}
    {!triggersState.loading && !definition ? <div className='alert alert-warning'>
      {t('The trigger of this automat is not available. Select a trigger in the first tab.')}
    </div> : null}

    {definition ? <div className='card'>
      <div className='card-header flex items-center gap-2'>
        <span className='badge badge-secondary'>{t('WHEN')}</span>
        <i className={definition.icon} />
        <b>{definition.title}</b>
        {definition.app ? <span className='badge badge-info text-xs'>{definition.app}</span> : null}
      </div>
      <div className='card-body flex flex-col gap-2'>
        {definition.recordModelSelectable ? <>
          <Input field='model' />
          {model
            ? <div className='text-sm text-gray-500'>{t('Conditions are checked only for saved records of this model. The "Field" inputs below offer the fields of this model and of its related records.')}</div>
            : <div className='alert alert-warning'>
              {t('No record model is selected, so this automat is evaluated whenever a record of any model (deal, order, task, ...) is saved. Select a record model unless the conditions are generic on purpose. With a record model selected, you can also pick fields from a list.')}
            </div>
          }
        </> : null}
        {!definition.recordModelSelectable && definition.model ? <div className='text-sm'>
          {t('The saved record is')} <b>{definition.modelLabel}</b>. {t('The "Field" inputs below offer its fields and fields of its related records.')}
        </div> : null}
        {definition.fields ? <div className='text-sm'>
          {t('The "Field" inputs below offer the fields this trigger passes as the saved record.')}
        </div> : null}
        {definition.arguments.length > 0 ? <div className='text-sm text-gray-500'>
          {t('Data passed by this trigger to conditions and actions')}:
          <ul className='list-disc ml-6'>
            {definition.arguments.map((a) => <li key={a.name}><code>{a.name}</code> - {a.description}</li>)}
          </ul>
        </div> : null}
      </div>
    </div> : null}

    <ConditionsEditor field='conditions' />
    <JsonEditor field='conditions' />
  </div>;
}

/** TabActions */
const TabActions = (props: FormAutomatProps) => {
  return <div className='flex flex-col gap-2'>
    <div className='alert alert-info'>
      {t('Actions are executed one after another, from top to bottom. Use the arrows to change their order.')}
      {' '}{t('Actions working with "the saved record" change the saved record passed by the trigger (e.g. the record that was just saved).')}
      {' '}{t('Changes made by actions are written directly to the database and do not start other automats.')}
    </div>
    <ActionsEditor field='actions' />
    <JsonEditor field='actions' />
  </div>;
}

/** TabExamples */
const TabExamples = (props: FormAutomatProps) => {
  const form = React.useContext(FormMetaContext);
  const conditions = parseRuleList(useRecordField('conditions'));
  const actions = parseRuleList(useRecordField('actions'));
  const [appliedExample, setAppliedExample] = React.useState<string>('');
  const [query, setQuery] = React.useState<string>('');
  const [examples, setExamples] = React.useState<Array<AutomatExample>>([]);
  const [loading, setLoading] = React.useState<boolean>(true);
  const [error, setError] = React.useState<string>('');

  // Examples are registered by apps (Services\Manager::addExample()). Reloaded on each change of the search query.
  React.useEffect(() => {
    let cancelled = false;
    setLoading(true);

    request.get(
      'automats/api/get-examples',
      { q: query },
      (data: any) => {
        if (cancelled) return;
        if (data?.status == 'success' && Array.isArray(data.examples)) {
          setExamples(data.examples);
          setError('');
        } else {
          setExamples([]);
          setError(String(data?.message ?? t('Failed to load examples.')));
        }
        setLoading(false);
      },
      (err: any) => {
        if (cancelled) return;
        setExamples([]);
        setError(String(err?.message ?? t('Failed to load examples.')));
        setLoading(false);
      }
    );

    return () => { cancelled = true; };
  }, [query]);

  const applyExample = (example: AutomatExample) => {
    const hasContent = conditions.items.length > 0 || actions.items.length > 0 || !!conditions.error || !!actions.error;
    if (hasContent && !window.confirm(t('This replaces the current name, description, trigger, record model, conditions and actions. Continue?'))) return;

    form.changeRecord({
      name: example.name,
      description: example.title,
      trigger: example.trigger,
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
      {t('Example loaded')}: <b>{appliedExample}</b>. {t('Review the Conditions and Actions tabs, then click Save.')}
    </div> : null}
    <div className='flex items-center gap-2'>
      <i className='fas fa-magnifying-glass text-gray-400' />
      <input
        type='text'
        className='grow'
        value={query}
        placeholder={t('Search examples, e.g. deal, lead, task, sign in, ...')}
        onChange={(e) => setQuery(e.target.value)}
      />
      {loading ? <i className='fas fa-spinner fa-spin text-gray-400' /> : null}
    </div>
    {error ? <div className='alert alert-danger'>{error}</div> : null}
    {!loading && !error && examples.length == 0 ? <div className='text-sm text-gray-500'>
      {query == '' ? t('No examples are available.') : t('No examples match your search.')}
    </div> : null}
    {examples.map((example, index) => <div key={(example.app ?? '') + '-' + index + '-' + example.name} className='card'>
      <div className='card-header flex items-center gap-2'>
        <i className='fas fa-lightbulb' />
        <b>{example.title}</b>
        {example.app ? <span className='badge badge-info'>{example.app}</span> : null}
        <div className='grow'></div>
        {form.readonly ? null : <button className='btn btn-add-outline btn-small' onClick={() => applyExample(example)}>
          <span className='icon'><i className='fas fa-copy' /></span>
          <span className='text'>{t('Use this example')}</span>
        </button>}
      </div>
      <div className='card-body flex flex-col gap-2'>
        <div className='text-sm text-gray-500'>{example.description}</div>
        <RuleSummary
          trigger={example.trigger}
          recordModel={recordModelLabel(form?.description?.inputs?.model?.enumValues, example.model)}
          conditions={example.conditions}
          actions={example.actions}
        />
      </div>
    </div>)}
  </div>;
}

/** TabHelp */
const TabHelp = (props: FormAutomatProps) => {
  const actionsState = useAutomatActions();
  const triggersState = useAutomatTriggers();

  const actionList = (actions: Array<ActionDefinition>) => <table className='table-default dense'>
    <tbody>
      {actions.map((b) => <tr key={b.className}>
        <td className='whitespace-nowrap'><i className={b.icon + ' mr-2'} /><b>{t(b.title)}</b></td>
        <td>{t(b.description)}</td>
        <td className='whitespace-nowrap'>{b.app ? <span className='badge badge-info'>{b.app}</span> : null}</td>
      </tr>)}
    </tbody>
  </table>;

  return <div className='flex flex-col gap-4'>
    <div className='card'>
      <div className='card-header'>{t('How an automat is evaluated')}</div>
      <div className='card-body'>
        <ol className='list-decimal ml-6 flex flex-col gap-1'>
          <li>
            <b>{t('Trigger')}</b> - {t('the event which starts the automat (a record is saved, a user signs in, ...). Each trigger passes "the saved record" and other data to conditions and actions. See "Available triggers" below.')}
          </li>
          <li>
            <b>{t('Record model')}</b> - {t('for "A record is saved", only automats for the model of the saved record (e.g. Deals > Deal) and automats without a record model are taken. Set it in the Conditions tab. Other triggers have a fixed saved record.')}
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
      <div className='card-header'>{t('Available triggers')}</div>
      <div className='card-body flex flex-col gap-2'>
        <div className='text-sm text-gray-500'>{t('Triggers are provided by the enabled apps. Each app can register its own triggers in its Integrations/Automat.php with addTrigger() of the Automat manager.')}</div>
        {triggersState.loading ? <div className='text-sm text-gray-500'><i className='fas fa-spinner fa-spin mr-2' />{t('Loading triggers...')}</div> : null}
        {triggersState.error ? <div className='alert alert-danger'>{t('Triggers could not be loaded')}: {triggersState.error}</div> : null}
        <table className='table-default dense'>
          <tbody>
            {triggersState.triggers.map((d) => <tr key={d.trigger}>
              <td className='whitespace-nowrap'><i className={d.icon + ' mr-2'} /><b>{d.title}</b><br/><code className='text-xs'>{d.trigger}</code></td>
              <td>
                {d.description}
                {d.arguments.length > 0 ? <div className='text-xs text-gray-500 mt-1'>
                  {d.arguments.map((a) => <div key={a.name}><code>{a.name}</code> - {a.description}</div>)}
                </div> : null}
              </td>
              <td className='whitespace-nowrap'>{d.app ? <span className='badge badge-info'>{d.app}</span> : null}</td>
            </tr>)}
          </tbody>
        </table>
      </div>
    </div>

    <div className='card'>
      <div className='card-header'>{t('Available conditions')}</div>
      <div className='card-body'>{actionList(EVALUATORS)}</div>
    </div>

    <div className='card'>
      <div className='card-header'>{t('Available actions')}</div>
      <div className='card-body flex flex-col gap-2'>
        <div className='text-sm text-gray-500'>{t('Actions are provided by the enabled apps. Each app can register its own actions in its Integrations/Automat.php with addAction() of the Automat manager.')}</div>
        {actionsState.loading ? <div className='text-sm text-gray-500'><i className='fas fa-spinner fa-spin mr-2' />{t('Loading actions...')}</div> : null}
        {actionsState.error ? <div className='alert alert-danger'>{t('Actions could not be loaded')}: {actionsState.error}</div> : null}
        {actionList(actionsState.actions)}
      </div>
    </div>

    <div className='card'>
      <div className='card-header'>{t('Tips')}</div>
      <div className='card-body'>
        <ul className='list-disc ml-6 flex flex-col gap-1'>
          <li>{t('Fields are database column names, e.g. is_closed, price_excl_vat or id_workflow_step. When a record model is selected, you pick them from a list.')}</li>
          <li>{t('Yes / no fields store 1 (yes) and 0 (no).')}</li>
          <li>{t('Workflow step tags (e.g. deal-won, order-paid) are defined for each step in Settings > Workflows.')}</li>
          <li>{t('Select a record model in the Conditions tab. Without it, the automat is evaluated for every saved record, so its conditions must make sure it matches only the records you want.')}</li>
          <li>{t('"Send email to administrator" requires SMTP to be configured. It is sent to all active users of type Administrator.')}</li>
          <li>{t('"Create a notification", "Create a task" and "Add a calendar event" require the Notifications, Tasks and Calendar apps. Records they create do not start other automats.')}</li>
          <li>{t('Users in "Create a task" and "Add a calendar event" are optional. If none is selected, the user who triggered the automat (saved the record or signed in) is used.')}</li>
          <li>{t('Every executed action is written to the log. If an action fails (e.g. the field does not exist or a required app is not enabled), the reason is written to the log as a warning and the remaining actions of the automat are skipped. Use the "Write a message to the log" action to test that your automat fires.')}</li>
          <li>{t('Apps can provide their own actions (registered in their Integrations/Automat.php). A condition or action whose class is not available (e.g. its app is disabled) is shown as unknown; edit it in "Edit as JSON".')}</li>
        </ul>
      </div>
    </div>
  </div>;
}

/** TabLogs: entries of the log of automats written by this automat */
const TabLogs = (props: FormAutomatProps) => {
  const form = React.useContext(FormMetaContext);
  return form.id > 0 ?
    <TableLogs
      uid={props.uid + '_table_logs'}
      tag={props.uid + '_table_logs'}
      parentForm={form}
      idAutomat={form.id}
      readonly={true}
    />
  : <div className='alert alert-info'>{t('The log is available after the automat is saved.')}</div>;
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
      logs: {title: T.translate('Log'), icon: 'fas fa-file-lines', content: () => <TabLogs {...props} />},
      help: {title: T.translate('How it works'), icon: 'fas fa-circle-question', content: () => <TabHelp {...props} />},
    }}
    {...props}
    onAfterRecordLoaded={(form: FormMeta, record: any) => {
      // Only administrators can modify automats (see Models/Automat::getPermissions()).
      // The Form resets `readonly` when a record is loaded, so it is set again here.
      if (Array.isArray(record?._PERMISSIONS) && record._PERMISSIONS[2] === false) form.setReadonly(true);
      if (props.onAfterRecordLoaded) props.onAfterRecordLoaded(form, record);
    }}
  ></Form>;
}

export default FormAutomat;
