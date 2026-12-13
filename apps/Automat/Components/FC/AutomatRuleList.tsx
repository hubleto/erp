import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import request from '@hubleto/react-ui/core/Request';
import { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import {
  type RuleKind, type RuleItem, type BlockDefinition, type ArgumentDefinition, type FieldOption,
  TRIGGER_ON_MODEL_AFTER_UPDATE,
  argumentsOf, catalogFor, classKeyFor, createItem, findBlock, findTrigger, parseRuleList, reservedArgumentNames,
  serializeRuleList, userLabel,
} from './AutomatCatalog';
import { AutomatFieldsContext, useAutomatFields } from './useAutomatFields';
import { useAutomatActions } from './useAutomatActions';
import { useAutomatTriggers } from './useAutomatTriggers';
import WorkflowStepTagInput from './WorkflowStepTagInput';
import UserSelectInput from '@hubleto/react-ui/components/fc/Inputs/UserSelect';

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

/**
 * Loads active users. Shares the cache with Hubleto user inputs (globalThis.hubleto.users, keyed by user ID).
 */
let pendingUsersRequest: Promise<any> | null = null;

const loadUsers = (): Promise<any> => {
  if (!pendingUsersRequest) {
    pendingUsersRequest = new Promise((resolve, reject) => {
      request.post('api/get-users', {}, {},
        (data: any) => {
          if ((globalThis as any).hubleto) (globalThis as any).hubleto.users = data;
          resolve(data ?? {});
        },
        (err: any) => {
          pendingUsersRequest = null; // allow retry
          reject(err);
        }
      );
    });
  }
  return pendingUsersRequest;
};

const useUsers = (): { users: any, error: string } => {
  const [users, setUsers] = React.useState<any>((globalThis as any).hubleto?.users ?? null);
  const [error, setError] = React.useState<string>('');

  React.useEffect(() => {
    if (users) return;
    let cancelled = false;
    loadUsers().then(
      (data: any) => { if (!cancelled) setUsers(data); },
      (err: any) => { if (!cancelled) setError(String(err?.message ?? 'Failed to load users.')); }
    );
    return () => { cancelled = true; };
  }, []);

  return { users, error };
};

/** Select of a user. Empty value = the user who triggered the automat. */
const UserInput = (props: { value: string, readonly: boolean, onChange: (value: string) => void }) => {
  const { users, error } = useUsers();
  const value = props.value ? String(props.value) : '';

  if (error) return <div className='flex flex-col gap-1 w-full'>
    <input
      type='text'
      value={value}
      placeholder={t('User ID')}
      disabled={props.readonly}
      onChange={(e) => props.onChange(e.currentTarget.value)}
    />
    <div className='text-sm text-red-600'>{t('Users could not be loaded')}: {error}</div>
  </div>;

  const userList: Array<any> = users ? Object.values(users) : [];
  const isKnown = !value || userList.some((u: any) => String(u.id) == value);

  return <select
    value={value}
    disabled={props.readonly || !users}
    onChange={(e) => props.onChange(e.currentTarget.value)}
  >
    <option value=''>{users ? t('-- The user who triggered the automat --') : t('Loading users...')}</option>
    {isKnown ? null : <option value={value}>{t('User')} #{value} ({t('inactive or unknown')})</option>}
    {userList.map((u: any) => <option key={u.id} value={String(u.id)}>{userLabel(u.id, t)}{u.email ? ' (' + u.email + ')' : ''}</option>)}
  </select>;
}

/**
 * Select of a record for a lookup field (e.g. a customer for id_customer), with a search.
 * Records are loaded from `automats/api/get-lookup-options`. Empty value = no record.
 */
const LookupValueInput = (props: { model: string, value: string, readonly: boolean, onChange: (value: string) => void }) => {
  const [search, setSearch] = React.useState<string>('');
  const [options, setOptions] = React.useState<Array<{ id: number, label: string }> | null>(null);
  const [error, setError] = React.useState<string>('');
  const value = props.value ? String(props.value) : '';

  // Reloaded on each change of the search. The current value is always included in the options.
  React.useEffect(() => {
    let cancelled = false;
    request.get(
      'automats/api/get-lookup-options',
      { model: props.model, search: search, selected: value || 0 },
      (data: any) => {
        if (cancelled) return;
        if (data?.status == 'success' && Array.isArray(data.options)) {
          setOptions(data.options);
          setError('');
        } else {
          setOptions([]);
          setError(String(data?.message ?? 'Failed to load records.'));
        }
      },
      (err: any) => {
        if (cancelled) return;
        setOptions([]);
        setError(String(err?.message ?? 'Failed to load records.'));
      }
    );
    return () => { cancelled = true; };
  }, [props.model, search]);

  return <div className='flex flex-col gap-1 w-full'>
    {props.readonly ? null : <input
      type='text'
      value={search}
      placeholder={t('Search records...')}
      onChange={(e) => setSearch(e.currentTarget.value)}
    />}
    <select
      value={value}
      disabled={props.readonly || options === null}
      onChange={(e) => props.onChange(e.currentTarget.value)}
    >
      <option value=''>{options === null ? t('Loading records...') : t('-- Empty (no record) --')}</option>
      {(options ?? []).map((o) => <option key={o.id} value={String(o.id)}>{o.label || ('#' + o.id)}</option>)}
    </select>
    {error ? <div className='text-sm text-red-600'>{t('Records could not be loaded')}: {error}</div> : null}
  </div>;
}

/**
 * Input for a value of a field (argument type 'fieldValue'). The input depends on the type of the field
 * selected in another argument: yes/no, number, date, time, color, enum values, lookup or text.
 * Falls back to a text input when the field is unknown (fields not loaded or no record model selected).
 */
const FieldValueInput = (props: { arg: ArgumentDefinition, fieldName: string, value: string, readonly: boolean, onChange: (value: string) => void }) => {
  const { arg, fieldName, readonly } = props;
  const { fields } = React.useContext(AutomatFieldsContext);
  const value = props.value === undefined || props.value === null ? '' : String(props.value);
  const field: FieldOption | null = (fields ?? []).find((f) => f.value == fieldName) ?? null;

  const input = (type: string, inputProps: any = {}) => <input
    type={type}
    value={value}
    placeholder={arg.placeholder ? t(arg.placeholder) : ''}
    disabled={readonly}
    onChange={(e) => props.onChange(e.currentTarget.value)}
    {...inputProps}
  />;

  const select = (options: { [value: string]: string }) => <select
    value={value}
    disabled={readonly}
    onChange={(e) => props.onChange(e.currentTarget.value)}
  >
    <option value=''>{t('-- Empty --')}</option>
    {value !== '' && !(value in options) ? <option value={value}>{value} ({t('unknown value')})</option> : null}
    {Object.keys(options).map((v) => <option key={v} value={v}>{t(String(options[v]))}</option>)}
  </select>;

  if (!field) return input('text');

  if (field.enumValues && Object.keys(field.enumValues).length > 0) return select(field.enumValues);

  switch (field.type) {
    case 'boolean':
      return select({ '1': t('Yes'), '0': t('No') });
    case 'int':
    case 'year':
      return input('number', { step: 1 });
    case 'decimal':
    case 'currency':
      return input('number', { step: 'any' });
    case 'date':
      return input('date');
    case 'time':
      return input('time');
    case 'datetime':
      // stored as 'Y-m-d H:i:s', the input works with 'Y-m-dTH:i'
      return <input
        type='datetime-local'
        value={value.replace(' ', 'T').substring(0, 16)}
        disabled={readonly}
        onChange={(e) => props.onChange(e.currentTarget.value ? e.currentTarget.value.replace('T', ' ') + ':00' : '')}
      />;
    case 'color':
      return input('color');
    case 'lookup':
      return field.lookupModel
        ? <LookupValueInput model={field.lookupModel} value={value} readonly={readonly} onChange={props.onChange} />
        : input('number', { step: 1 });
    case 'text':
      return <textarea
        value={value}
        placeholder={arg.placeholder ? t(arg.placeholder) : ''}
        disabled={readonly}
        onChange={(e) => props.onChange(e.currentTarget.value)}
      />;
    default:
      return input('text');
  }
}

/**
 * Input for a field (column) of the record. A select with fields of the selected record model
 * (or of the signed-in user), or a text input if the fields are not known.
 */
const FieldInput = (props: { arg: ArgumentDefinition, value: string, readonly: boolean, onChange: (value: string) => void }) => {
  const { arg, value, readonly } = props;
  const { fields, loading, error } = React.useContext(AutomatFieldsContext);

  if (fields === null) {
    return <div className='flex flex-col gap-1 w-full'>
      <input
        type='text'
        value={value ?? ''}
        placeholder={arg.placeholder ? t(arg.placeholder) : ''}
        disabled={readonly}
        onChange={(e) => props.onChange(e.currentTarget.value)}
      />
      {loading ? <div className='text-sm text-gray-500'>{t('Loading fields...')}</div> : null}
      {error ? <div className='text-sm text-red-600'>{t('Fields could not be loaded')}: {error}</div> : null}
    </div>;
  }

  const options = fields.filter((f) => arg.fieldScope == 'all' || !f.relation);
  const isKnown = !value || options.some((f) => f.value == value);

  return <select
    value={value ?? ''}
    disabled={readonly}
    onChange={(e) => props.onChange(e.currentTarget.value)}
  >
    <option value=''>{t('-- Select field --')}</option>
    {isKnown ? null : <option value={value}>{value} ({t('not available for the selected record model')})</option>}
    {options.map((f) => <option key={f.value} value={f.value}>{t(f.label)}</option>)}
  </select>;
}

/** One extra (arbitrary) argument. The name is applied when the input loses focus. */
const ExtraArgumentRow = (props: {
  key?: any,
  name: string,
  value: any,
  readonly: boolean,
  isNameTaken: (name: string) => boolean,
  onRename: (newName: string) => void,
  onChange: (value: string) => void,
  onDelete: () => void,
}) => {
  const [name, setName] = React.useState<string>(props.name);
  const [error, setError] = React.useState<string>('');

  return <div className='flex flex-col gap-1'>
    <div className='flex gap-2 items-center'>
      <input
        type='text'
        className='w-1/3'
        value={name}
        placeholder={t('name')}
        disabled={props.readonly}
        onChange={(e) => setName(e.currentTarget.value)}
        onBlur={() => {
          const newName = name.trim();
          if (newName == props.name) { setError(''); return; }
          if (newName == '' || props.isNameTaken(newName)) {
            setError(t('The name must be unique and not empty. Change was not applied.'));
            setName(props.name);
            return;
          }
          setError('');
          props.onRename(newName);
        }}
      />
      <input
        type='text'
        className='grow'
        value={typeof props.value === 'string' ? props.value : JSON.stringify(props.value)}
        placeholder={t('value')}
        disabled={props.readonly}
        onChange={(e) => props.onChange(e.currentTarget.value)}
      />
      {props.readonly ? null : <button className='btn btn-transparent btn-small' title={t('Remove')} onClick={() => props.onDelete()}>
        <span className='icon'><i className='fas fa-xmark' /></span>
      </button>}
    </div>
    {error ? <div className='text-sm text-red-600'>{error}</div> : null}
  </div>;
}

/** Editor for extra (arbitrary) arguments, i.e. arguments not defined by the block. */
const ExtraArgumentsEditor = (props: { block: BlockDefinition, args: any, readonly: boolean, onChange: (args: any) => void }) => {
  const { block, args, readonly } = props;
  const definedNames = block.arguments.map((a) => a.name);
  const extraNames = Object.keys(args).filter((n) => !definedNames.includes(n));

  // names of arguments added by triggers (loaded by AutomatRuleList with useAutomatTriggers)
  const isNameTaken = (n: string) => definedNames.includes(n) || reservedArgumentNames().includes(n) || n in args;

  /** Renames a key, keeping the order of arguments. */
  const rename = (oldName: string, newName: string) => {
    const newArgs: any = {};
    Object.keys(args).forEach((k) => { newArgs[k == oldName ? newName : k] = args[k]; });
    props.onChange(newArgs);
  };

  const addArgument = () => {
    let i = extraNames.length + 1;
    while (isNameTaken('arg' + i)) i++;
    props.onChange({ ...args, ['arg' + i]: '' });
  };

  return <Field
    title={t('Additional arguments')}
    hint={t('Any number of name / value pairs. All of them are included in the email.')}
  >
    <div className='flex flex-col gap-1 w-full'>
      {extraNames.length == 0 ? <div className='text-sm text-gray-500'>{t('No additional arguments.')}</div> : null}
      {extraNames.map((n) => <ExtraArgumentRow
        key={n}
        name={n}
        value={args[n]}
        readonly={readonly}
        isNameTaken={isNameTaken}
        onRename={(newName) => rename(n, newName)}
        onChange={(v) => props.onChange({ ...args, [n]: v })}
        onDelete={() => {
          const newArgs = { ...args };
          delete newArgs[n];
          props.onChange(newArgs);
        }}
      />)}
      {readonly ? null : <div>
        <button className='btn btn-add-outline btn-small' onClick={addArgument}>
          <span className='icon'><i className='fas fa-plus' /></span>
          <span className='text'>{t('Add argument')}</span>
        </button>
      </div>}
    </div>
  </Field>;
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
    const newArgs = { ...args, [name]: value };

    // When the field changes, values entered for the previous field (arguments of type 'fieldValue') are cleared,
    // because they may not fit the new field (e.g. a customer ID for a yes/no field).
    if (block && args[name] !== value) {
      block.arguments.forEach((a) => {
        if (a.type == 'fieldValue' && a.fieldArgument == name) newArgs[a.name] = '';
      });
    }

    props.onChange({ ...item, arguments: newArgs });
  };

  const badge = kind == 'condition'
    ? <span className='badge badge-info'>{index == 0 ? t('IF') : t('AND')}</span>
    : <span className='badge badge-violet'>{index == 0 ? t('THEN') : t('AND THEN')}</span>
  ;

  const renderArgumentInput = (arg: ArgumentDefinition) => {
    switch (arg.type) {
      case 'select':
        return <select
          value={args[arg.name] ?? arg.defaultValue ?? ''}
          disabled={readonly}
          onChange={(e) => setArgument(arg.name, e.currentTarget.value)}
        >
          {Object.keys(arg.options ?? {}).map((v) => <option key={v} value={v}>{v} &nbsp; ({t(arg.options?.[v] ?? v)})</option>)}
        </select>;
      case 'field':
        return <FieldInput arg={arg} value={args[arg.name] ?? ''} readonly={readonly} onChange={(v) => setArgument(arg.name, v)} />;
      case 'user':
        return <UserInput value={args[arg.name] ?? ''} readonly={readonly} onChange={(v) => setArgument(arg.name, v)} />;
      case 'userSelect':
        return <UserSelectInput
          uid={'automat_argument_' + arg.name}
          value={args[arg.name] ? Number(args[arg.name]) : null}
          readonly={readonly}
          description={{ title: t(arg.title) }}
          onChange={(input: any, value: any) => setArgument(arg.name, value ? String(value) : '')}
        />;
      case 'lookup':
        return <LookupValueInput model={arg.lookupModel ?? ''} value={args[arg.name] ?? ''} readonly={readonly} onChange={(v) => setArgument(arg.name, v)} />;
      case 'workflowStepTag':
        return <WorkflowStepTagInput value={args[arg.name] ?? ''} readonly={readonly} onChange={(v) => setArgument(arg.name, v)} />;
      case 'fieldValue':
        return <FieldValueInput
          arg={arg}
          fieldName={args[arg.fieldArgument ?? ''] ?? ''}
          value={args[arg.name] ?? ''}
          readonly={readonly}
          onChange={(v) => setArgument(arg.name, v)}
        />;
      default:
        return <input
          type='text'
          value={args[arg.name] ?? ''}
          placeholder={arg.placeholder ? t(arg.placeholder) : ''}
          disabled={readonly}
          onChange={(e) => setArgument(arg.name, e.currentTarget.value)}
        />;
    }
  };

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
            {renderArgumentInput(arg)}
          </Field>)}
        </div>
        {block.allowExtraArguments ?
          <ExtraArgumentsEditor block={block} args={args} readonly={readonly} onChange={(a) => props.onChange({ ...item, arguments: a })} />
        : null}
      </> : <>
        <div className='text-sm text-gray-500'>
          {kind == 'condition'
            ? t('A PHP class implementing AutomatEvaluatorInterface. Use this for conditions provided by other apps.')
            : t('A PHP class implementing AutomatActionInterface. Use this for actions which are not offered in the list (apps register their actions in their Integrations/Automat.php with addAction() of the Automat manager).')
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
  const trigger: string = useRecordField('trigger', TRIGGER_ON_MODEL_AFTER_UPDATE) ?? TRIGGER_ON_MODEL_AFTER_UPDATE;
  const model: string = useRecordField('model', '') ?? '';
  const fields = useAutomatFields(trigger, model);
  const actionsState = useAutomatActions();
  useAutomatTriggers(); // re-render when triggers are loaded (findTrigger, reservedArgumentNames)
  const readonly = !!form.readonly;

  const { items, error } = parseRuleList(value);

  // Actions are loaded from the API. Until then, configured actions cannot be matched with their definitions.
  if (kind == 'action' && actionsState.loading) {
    return <div className='text-sm text-gray-500'><i className='fas fa-spinner fa-spin mr-2' />{t('Loading actions...')}</div>;
  }

  const save = (newItems: Array<RuleItem>) => {
    form.changeField({ field: field }, serializeRuleList(newItems));
  };

  if (error) {
    return <div className='alert alert-danger'>
      {t('This list cannot be displayed in the visual editor')}: {t(error)}<br/>
      {t('Fix it in the "Edit as JSON" section below.')}
    </div>;
  }

  const noConditionsText = findTrigger(trigger)?.noConditionsText
    || t('No conditions yet. Without conditions, the actions run every time the trigger happens.');

  return <AutomatFieldsContext.Provider value={fields}>
    <div className='flex flex-col gap-2'>
      {kind == 'action' && actionsState.error ? <div className='alert alert-danger'>
        {t('Actions could not be loaded')}: {actionsState.error}
      </div> : null}
      {items.length == 0 ? <div className='alert alert-info'>
        {kind == 'condition' ? noConditionsText : t('No actions yet. Add an action below, otherwise this automat does nothing.')}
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
            title={(block.app ? block.app + ': ' : '') + t(block.description)}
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
    </div>
  </AutomatFieldsContext.Provider>;
}

export default AutomatRuleList;
