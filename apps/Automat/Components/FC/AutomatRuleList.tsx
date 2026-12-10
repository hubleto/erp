import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import {
  type RuleKind, type RuleItem, type BlockDefinition,
  argumentsOf, catalogFor, classKeyFor, createItem, findBlock, parseRuleList, serializeRuleList,
} from './AutomatCatalog';

const componentName = 'AutomatRuleList';
const parentApp = 'Hubleto/App/Community/Automat';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);
const t = (s: string) => T.translate(s);

/** Labelled input in the standard Hubleto look. */
const Field = (props: { key?: any, title: string, hint?: string, children: any }) => {
  return <div className='input-wrapper grow'>
    <label className='input-label'>
      {props.title}
      {props.hint ? <i className='fas fa-circle-question ml-2' title={props.hint} /> : null}
    </label>
    <div className='input-body'>{props.children}</div>
  </div>;
}

/** Editor for arguments of a class which is not in the catalog (e.g. provided by another app). */
const CustomArgumentsEditor = (props: { key?: any, value: any, readonly: boolean, onChange: (args: any) => void }) => {
  const [text, setText] = React.useState<string>(JSON.stringify(props.value ?? {}, null, 2));
  const [error, setError] = React.useState<string>('');

  return <Field title={t('Arguments (JSON object)')} hint={t('Passed to the class as $arguments.')}>
    <div className='flex flex-col gap-1 w-full'>
      <textarea
        rows={4}
        value={text}
        disabled={props.readonly}
        style={{fontFamily: 'Courier'}}
        onChange={(e) => setText(e.currentTarget.value)}
        onBlur={() => {
          try {
            const parsed = text.trim() == '' ? {} : JSON.parse(text);
            if (parsed === null || typeof parsed !== 'object' || Array.isArray(parsed)) throw new Error();
            setError('');
            props.onChange(parsed);
          } catch (e) {
            setError(t('Arguments must be a JSON object, e.g. {"column": "is_closed"}. Changes were not applied.'));
          }
        }}
      />
      {error ? <div className='text-red-600 text-sm'>{error}</div> : null}
    </div>
  </Field>;
}

/** One condition or action. */
const RuleItemCard = (props: {
  key?: any,
  kind: RuleKind,
  item: RuleItem,
  index: number,
  count: number,
  readonly: boolean,
  onChange: (item: RuleItem) => void,
  onMove: (delta: number) => void,
  onDelete: () => void,
}) => {
  const { kind, item, index, count, readonly } = props;
  const classKey = classKeyFor(kind);
  const className: string = item?.[classKey] ?? '';
  const block: BlockDefinition | null = findBlock(kind, className);
  const args = argumentsOf(item);

  const setArgument = (name: string, value: any) => {
    props.onChange({ ...item, arguments: { ...args, [name]: value } });
  };

  const badge = kind == 'condition'
    ? <span className='badge badge-info'>{index == 0 ? t('IF') : t('AND')}</span>
    : <span className='badge badge-violet'>{index == 0 ? t('THEN') : t('AND THEN')}</span>
  ;

  return <div className='card'>
    <div className='card-header flex items-center gap-2'>
      {badge}
      <i className={block ? block.icon : 'fas fa-puzzle-piece'} />
      <b>{block ? t(block.title) : t('Custom class')}</b>
      <div className='grow'></div>
      {readonly ? null : <div className='flex gap-1'>
        <button className='btn btn-transparent btn-small' disabled={index == 0} title={t('Move up')} onClick={() => props.onMove(-1)}>
          <span className='icon'><i className='fas fa-arrow-up' /></span>
        </button>
        <button className='btn btn-transparent btn-small' disabled={index == count - 1} title={t('Move down')} onClick={() => props.onMove(1)}>
          <span className='icon'><i className='fas fa-arrow-down' /></span>
        </button>
        <button className='btn btn-delete-outline btn-small' title={t('Remove')} onClick={() => props.onDelete()}>
          <span className='icon'><i className='fas fa-trash-can' /></span>
        </button>
      </div>}
    </div>
    <div className='card-body flex flex-col gap-2'>
      {block ? <>
        <div className='text-sm text-gray-500'>{t(block.description)}</div>
        <div className='flex-dyn gap-2'>
          {block.arguments.map((arg) => <Field key={arg.name} title={t(arg.title)} hint={arg.hint ? t(arg.hint) : undefined}>
            {arg.type == 'select' ?
              <select
                value={args[arg.name] ?? arg.defaultValue ?? ''}
                disabled={readonly}
                onChange={(e) => setArgument(arg.name, e.currentTarget.value)}
              >
                {Object.keys(arg.options ?? {}).map((v) => <option key={v} value={v}>{v} &nbsp; ({t(arg.options?.[v] ?? v)})</option>)}
              </select>
            :
              <input
                type='text'
                value={args[arg.name] ?? ''}
                placeholder={arg.placeholder ? t(arg.placeholder) : ''}
                disabled={readonly}
                onChange={(e) => setArgument(arg.name, e.currentTarget.value)}
              />
            }
          </Field>)}
        </div>
      </> : <>
        <div className='text-sm text-gray-500'>
          {kind == 'condition'
            ? t('A PHP class implementing AutomatEvaluatorInterface. Use this for conditions provided by other apps.')
            : t('A PHP class implementing AutomatActionInterface. Use this for actions provided by other apps.')
          }
        </div>
        <Field title={t('PHP class name')}>
          <input
            type='text'
            value={className}
            placeholder='Hubleto\App\Custom\MyApp\Automats\MyClass'
            disabled={readonly}
            onChange={(e) => props.onChange({ ...item, [classKey]: e.currentTarget.value })}
          />
        </Field>
        <CustomArgumentsEditor key={JSON.stringify(args)} value={args} readonly={readonly} onChange={(a) => props.onChange({ ...item, arguments: a })} />
      </>}
    </div>
  </div>;
}

/**
 * Visual editor for the `conditions` or `actions` column of an automat.
 * The column holds a JSON string; the editor parses it and writes it back on every change.
 */
const AutomatRuleList = (props: { kind: RuleKind, field: string }) => {
  const { kind, field } = props;
  const form = React.useContext(FormMetaContext);
  const value = useRecordField(field);
  const readonly = !!form.readonly;

  const { items, error } = parseRuleList(value);

  const save = (newItems: Array<RuleItem>) => {
    form.changeField({ field: field }, serializeRuleList(newItems));
  };

  if (error) {
    return <div className='alert alert-danger'>
      {t('This list cannot be displayed in the visual editor')}: {t(error)}<br/>
      {t('Fix it in the "Edit as JSON" section below.')}
    </div>;
  }

  return <div className='flex flex-col gap-2'>
    {items.length == 0 ? <div className='alert alert-info'>
      {kind == 'condition'
        ? t('No conditions yet. Without conditions, the actions run every time a record of the selected record model (or of any model, if none is selected) is saved.')
        : t('No actions yet. Add an action below, otherwise this automat does nothing.')
      }
    </div> : null}

    {items.map((item, index) => <RuleItemCard
      key={index}
      kind={kind}
      item={item}
      index={index}
      count={items.length}
      readonly={readonly}
      onChange={(newItem) => save(items.map((it, i) => (i == index ? newItem : it)))}
      onMove={(delta) => {
        const target = index + delta;
        if (target < 0 || target >= items.length) return;
        const newItems = [...items];
        [newItems[index], newItems[target]] = [newItems[target], newItems[index]];
        save(newItems);
      }}
      onDelete={() => save(items.filter((it, i) => i != index))}
    />)}

    {readonly ? null : <div className='flex flex-col gap-1 mt-2'>
      <div className='text-sm text-gray-500'>
        {kind == 'condition' ? t('Add a condition') : t('Add an action')}:
      </div>
      <div className='flex gap-2 flex-wrap'>
        {catalogFor(kind).map((block) => <button
          key={block.className}
          className='btn btn-add-outline'
          title={t(block.description)}
          onClick={() => save([...items, createItem(kind, block)])}
        >
          <span className='icon'><i className={block.icon} /></span>
          <span className='text'>{t(block.title)}</span>
        </button>)}
        <button
          className='btn btn-transparent'
          title={t('Condition or action implemented by another app')}
          onClick={() => save([...items, createItem(kind, null)])}
        >
          <span className='icon'><i className='fas fa-puzzle-piece' /></span>
          <span className='text'>{t('Custom class')}</span>
        </button>
      </div>
    </div>}
  </div>;
}

export default AutomatRuleList;
