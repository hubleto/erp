/**
 * Catalog of building blocks available in automats.
 *
 * Each condition (evaluator) and action is identified by a fully qualified PHP class name.
 * The PHP side (Services/Runner.php) instantiates the class and passes `arguments` to it,
 * together with arguments added by the trigger: usually `updatedModel` and `updatedRecord` (the "saved record"),
 * other data of the trigger (see `arguments` of TriggerDefinition) and always `automat` = { id, name, trigger }.
 *
 * Triggers are registered by apps (Automat Services\Integrations::addTrigger() in Integrations/Automat.php of the app) and loaded from the `automats/api/get-triggers`
 * API, see useAutomatTriggers.tsx. Conditions (evaluators) are defined below. Actions are registered by apps
 * (Automat Services\Manager::addAction() in Integrations/Automat.php of the app) and loaded from the `automats/api/get-actions` API, see useAutomatActions.tsx.
 */

const NS = 'Hubleto\\App\\Community\\Automat\\Automats\\';

export const CLASS_RECORD_COMPARE = NS + 'Evaluators\\RecordCompare';
export const CLASS_WORKFLOW_COMPARE = NS + 'Evaluators\\WorkflowCompare';

/** Default trigger of a new automat. */
export const TRIGGER_ON_MODEL_AFTER_UPDATE = 'onModelAfterUpdate';

/** Trigger, as returned by the `automats/api/get-triggers` API. Texts are already translated. */
export interface TriggerDefinition {
  /** Name of the trigger (event), stored in the `trigger` column. */
  trigger: string,
  /** Name of the app which provides the trigger. */
  app: string,
  title: string,
  icon: string,
  description: string,
  /** Text of the WHEN line in summaries. */
  summary: string,
  /** If true, the automat can be limited to a record model (the `model` column). */
  recordModelSelectable: boolean,
  /** Fixed record model of the "saved record" (fully qualified class). Empty = none. */
  model: string,
  /** Human readable name of `model`, e.g. "Worksheets > Activity". */
  modelLabel: string,
  /** Fixed fields of the "saved record", if it is not a record of a model (e.g. the signed-in user). */
  fields: Array<FieldOption> | null,
  /** Data passed to conditions and actions in addition to the saved record. */
  arguments: Array<{ name: string, description: string }>,
  /** Shown in the Conditions tab when there are no conditions. */
  noConditionsText: string,
}

/**
 * Triggers provided by apps. Filled by useAutomatTriggers() from the `automats/api/get-triggers` API.
 * Components which use triggers (findTrigger, describeTrigger) must call useAutomatTriggers(),
 * so that they are re-rendered when the triggers are loaded.
 */
let loadedTriggers: Array<TriggerDefinition> = [];

export const getTriggers = (): Array<TriggerDefinition> => loadedTriggers;

export const setTriggers = (triggers: Array<TriggerDefinition>): void => { loadedTriggers = triggers; };

export const findTrigger = (trigger: string): TriggerDefinition | null => {
  return loadedTriggers.find((d) => d.trigger == trigger) ?? null;
};

/** Argument names added by runner and triggers. They cannot be used as names of extra arguments. */
export const reservedArgumentNames = (): Array<string> => {
  const names = ['subject', 'updatedModel', 'updatedRecord', 'automat'];
  loadedTriggers.forEach((d) => d.arguments.forEach((a) => { if (!names.includes(a.name)) names.push(a.name); }));
  return names;
};

export type RuleKind = 'condition' | 'action';

export interface ArgumentDefinition {
  name: string,
  title: string,
  /**
   * 'field' = field (column) of the record. Rendered as a select when the list of fields is known
   * (record model is selected or trigger provides a fixed set of fields), otherwise as a text input.
   * 'fieldValue' = value for the field selected in the argument `fieldArgument`. The input depends on
   * the type of the field (yes/no, number, date, enum values, lookup, ...).
   * 'user' = ID of a user, selected from active users. Empty = the user who triggered the automat.
   * 'userSelect' = ID of a user, selected with the standard user selector (UserSelect). Empty = no user.
   * 'lookup' = ID of a record of the model in `lookupModel`, selected with the standard lookup input (LookupInput).
   * 'workflowStepTag' = tag of a workflow step, selected with the workflow selector.
   */
  type?: 'text' | 'select' | 'field' | 'fieldValue' | 'user' | 'userSelect' | 'lookup' | 'workflowStepTag',
  /** For type 'lookup': class of the model of the records, e.g. 'Hubleto\\App\\Community\\Mail\\Models\\Account'. */
  lookupModel?: string,
  /** For type 'field': 'all' includes fields of related records (CUSTOMER.name), 'own' does not. */
  fieldScope?: 'all' | 'own',
  /** For type 'fieldValue': name of the argument with the field. */
  fieldArgument?: string,
  options?: { [value: string]: string } | null,
  defaultValue?: string | null,
  /** Shown in the summary when the argument is empty. */
  emptyText?: string | null,
  placeholder?: string,
  hint?: string,
}

export interface BlockDefinition {
  className: string,
  /** Name of the app which provides the block (actions only). */
  app?: string,
  title: string,
  icon: string,
  description: string,
  arguments: Array<ArgumentDefinition>,
  /** If true, user can add any number of additional (arbitrary) arguments as key-value pairs. */
  allowExtraArguments?: boolean,
  /**
   * Short, human readable description of the configured block. Either a function, or a template
   * where `{name}` is replaced with the value of the argument (see renderSummary()).
   */
  summary: string | ((args: any, t: (s: string) => string) => string),
}

/** A field (column) which can be used in "Field" arguments. */
export interface FieldOption {
  value: string,
  label: string,
  /** Column type: boolean, int, decimal, varchar, text, lookup, date, datetime, ... */
  type?: string,
  relation?: boolean,
  /** [ value => label ] if the field has a fixed list of values. */
  enumValues?: { [value: string]: string } | null,
  /** Model of the records the field refers to (lookup fields only). */
  lookupModel?: string,
}

export interface RuleItem {
  evaluator?: string,
  action?: string,
  arguments?: any,
}

export const OPERATORS: { [value: string]: string } = {
  '=': 'is equal to',
  '!=': 'is not equal to',
  '>': 'is greater than',
  '>=': 'is greater than or equal to',
  '<': 'is less than',
  '<=': 'is less than or equal to',
};

const show = (v: any): string => (v === undefined || v === null || v === '' ? '?' : String(v));

/**
 * Label of a user argument (type 'user'). Uses the cache of users loaded by user inputs (globalThis.hubleto.users).
 * Empty value = the user who triggered the automat.
 */
export const userLabel = (idUser: any, t: (s: string) => string): string => {
  if (idUser === undefined || idUser === null || idUser === '' || idUser == 0) return t('the user who triggered the automat');
  const user = (globalThis as any).hubleto?.users?.[idUser];
  if (!user) return t('user') + ' #' + idUser;
  const name = ((user.first_name ?? '') + ' ' + (user.last_name ?? '')).trim();
  return name || user.nick || user.email || (t('user') + ' #' + idUser);
};

export const EVALUATORS: Array<BlockDefinition> = [
  {
    className: CLASS_RECORD_COMPARE,
    title: 'Field of the saved record',
    icon: 'fas fa-equals',
    description: 'Compares a field of the saved record with a value you enter. '
      + 'Use the database column name (e.g. is_closed, price). '
      + 'Related records are reached with UPPERCASE names and a dot, e.g. CUSTOMER.name (max. 2 dots).',
    arguments: [
      { name: 'column', title: 'Field', type: 'field', fieldScope: 'all', placeholder: 'e.g. is_closed, price, CUSTOMER.name' },
      { name: 'operator', title: 'Operator', type: 'select', options: OPERATORS, defaultValue: '=' },
      { name: 'value', title: 'Value', placeholder: 'e.g. 1', hint: 'Use 1 / 0 for yes / no fields.' },
    ],
    summary: (a, t) => t('field') + ' "' + show(a.column) + '" ' + t(OPERATORS[a.operator] ?? show(a.operator)) + ' "' + show(a.value) + '"',
  },
  {
    className: CLASS_WORKFLOW_COMPARE,
    title: 'Workflow step of the saved record',
    icon: 'fas fa-timeline',
    description: 'Checks the tag of the workflow step the saved record is in. '
      + 'Works for records with a workflow (deals, orders, projects, tasks, ...). '
      + 'Step tags are set in Settings > Workflows. Fill in one or both fields.',
    arguments: [
      { name: 'tagIs', title: 'Step tag is', type: 'workflowStepTag', placeholder: 'e.g. deal-won', hint: 'Select the step. Its tag is stored in the condition.' },
      { name: 'tagIsNot', title: 'Step tag is not', type: 'workflowStepTag', placeholder: 'e.g. deal-lost', hint: 'Select the step. Its tag is stored in the condition.' },
    ],
    summary: (a, t) => {
      const parts: Array<string> = [];
      if (a.tagIs) parts.push(t('workflow step is') + ' "' + a.tagIs + '"');
      if (a.tagIsNot) parts.push(t('workflow step is not') + ' "' + a.tagIsNot + '"');
      return parts.length > 0 ? parts.join(' ' + t('and') + ' ') : t('record is in any workflow step');
    },
  },
];

/**
 * Actions provided by apps. Filled by useAutomatActions() from the `automats/api/get-actions` API.
 * Components which use actions (catalogFor, findBlock, summarizeItem) must call useAutomatActions(),
 * so that they are re-rendered when the actions are loaded.
 */
let loadedActions: Array<BlockDefinition> = [];

export const getActions = (): Array<BlockDefinition> => loadedActions;

export const setActions = (actions: Array<BlockDefinition>): void => { loadedActions = actions; };

export const classKeyFor = (kind: RuleKind): 'evaluator' | 'action' => (kind == 'condition' ? 'evaluator' : 'action');

export const catalogFor = (kind: RuleKind): Array<BlockDefinition> => (kind == 'condition' ? EVALUATORS : getActions());

export const findBlock = (kind: RuleKind, className: string): BlockDefinition | null => {
  return catalogFor(kind).find((b) => b.className == className) ?? null;
};

/** Returns item's arguments as a plain object (PHP may serialize an empty object as []). */
export const argumentsOf = (item: RuleItem): any => {
  const a = item?.arguments;
  return (a && typeof a === 'object' && !Array.isArray(a)) ? a : {};
};

/** Creates a new item with default argument values. */
export const createItem = (kind: RuleKind, block: BlockDefinition | null): RuleItem => {
  const args: any = {};
  if (block) block.arguments.forEach((arg) => { args[arg.name] = arg.defaultValue ?? ''; });
  return { [classKeyFor(kind)]: block ? block.className : '', arguments: args };
};

/**
 * Parses value of the `conditions` or `actions` column.
 * The value comes from the database as a JSON string, but may already be an array.
 */
export const parseRuleList = (value: any): { items: Array<RuleItem>, error: string } => {
  if (value === null || value === undefined || value === '') return { items: [], error: '' };
  if (Array.isArray(value)) return { items: value, error: '' };
  if (typeof value === 'string') {
    try {
      const parsed = JSON.parse(value);
      if (parsed === null) return { items: [], error: '' };
      if (Array.isArray(parsed)) return { items: parsed, error: '' };
      return { items: [], error: 'The value is valid JSON, but it is not a list ([...]).' };
    } catch (e) {
      return { items: [], error: 'The value is not valid JSON.' };
    }
  }
  return { items: [], error: 'Unsupported value.' };
};

export const serializeRuleList = (items: Array<RuleItem>): string => JSON.stringify(items, null, 2);

/**
 * Value of an argument as shown in a summary: label of a user or of a select option, or the value itself.
 * Empty value is shown as `emptyText` of the argument (or '?').
 */
const formatArgumentValue = (arg: ArgumentDefinition | undefined, value: any, t: (s: string) => string): string => {
  const isEmpty = value === undefined || value === null || value === '';
  if (isEmpty) return arg?.emptyText ?? '?';
  if (arg?.type == 'user' || arg?.type == 'userSelect') return userLabel(value, t);
  if (arg?.type == 'select') return arg.options?.[value] ?? String(value);
  if (arg?.type == 'lookup') return '#' + String(value);
  return typeof value === 'object' ? JSON.stringify(value) : String(value);
};

/** Summary of a configured block. A template summary has `{name}` placeholders for arguments. */
export const renderSummary = (block: BlockDefinition, args: any, t: (s: string) => string): string => {
  if (typeof block.summary === 'function') return block.summary(args, t);
  const template = block.summary || block.title;
  return template.replace(/\{([A-Za-z0-9_]+)\}/g, (match: string, name: string) => {
    return formatArgumentValue(block.arguments.find((a) => a.name == name), args?.[name], t);
  });
};

/** Human readable one-line summary of a condition or action. */
export const summarizeItem = (kind: RuleKind, item: RuleItem, t: (s: string) => string): string => {
  const className = item?.[classKeyFor(kind)] ?? '';
  const block = findBlock(kind, className);
  if (block) return renderSummary(block, argumentsOf(item), t);
  const shortName = String(className).split('\\').pop();
  return (shortName ? shortName : t('(no class selected)')) + ' ' + JSON.stringify(argumentsOf(item));
};

/**
 * Example of an automat, as returned by the `automats/api/get-examples` API.
 * Examples are registered by apps with Automat Services\Manager::addExample() in Integrations/Automat.php of the app. Texts are already translated.
 */
export interface AutomatExample {
  /** Name of the app which provides the example. */
  app?: string,
  trigger: string,
  /** Record model (fully qualified model class name) the example is meant for. Empty = any. */
  model: string,
  name: string,
  title: string,
  description: string,
  conditions: Array<RuleItem>,
  actions: Array<RuleItem>,
}
