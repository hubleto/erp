/**
 * Catalog of triggers, conditions and actions available in automats, and functions working with them.
 *
 * Each condition (evaluator) and action is identified by a fully qualified PHP class name.
 * The PHP side (Services/Runner.php) instantiates the class and passes `arguments` to it,
 * together with arguments added by the trigger: usually `updatedModel` and `updatedRecord` (the "saved record"),
 * other data of the trigger (see `arguments` of TriggerDefinition) and always `automat` = { id, name, trigger }.
 *
 * Contents:
 *   - Triggers: registered by apps in PHP (Services\Integrations::addTrigger() in Integrations/Automat.php of the app),
 *     loaded from the `automats/api/get-triggers` API by Hooks/useAutomatTriggers.tsx. See getTriggers(), findTrigger().
 *   - Conditions: built-in evaluators in EVALUATORS. See findEvaluator(), createCondition(), summarizeCondition().
 *   - Actions: registered by apps in PHP (Services\Integrations::addAction() in Integrations/Automat.php of the app),
 *     loaded from the `automats/api/get-actions` API by Hooks/useAutomatActions.tsx. See getActions(), findAction(),
 *     createAction(), summarizeAction(). An app may provide its own UI for its action: a React component
 *     named in `editorComponent` of the action (see ActionsEditor.tsx).
 *   - Configured conditions and actions: parseRuleList() and serializeRuleList() for the JSON in the `conditions`
 *     and `actions` columns, argumentsOf(), renderSummary().
 *
 * Interfaces (TriggerDefinition, ActionDefinition, RuleItem, ...) are in Interfaces.tsx.
 * The editors using the catalog are ConditionsEditor.tsx and ActionsEditor.tsx.
 */

import {
  type ActionDefinition, type ArgumentDefinition, type RuleItem, type TriggerDefinition,
} from './Interfaces';

const NS = 'Hubleto\\App\\Community\\Automat\\Automats\\';

export const CLASS_RECORD_COMPARE = NS + 'Evaluators\\RecordCompare';
export const CLASS_WORKFLOW_COMPARE = NS + 'Evaluators\\WorkflowCompare';

/** Default trigger of a new automat. */
export const TRIGGER_ON_MODEL_AFTER_UPDATE = 'onModelAfterUpdate';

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

export const EVALUATORS: Array<ActionDefinition> = [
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
 * Components which use actions (getActions, findAction, summarizeAction) must call useAutomatActions(),
 * so that they are re-rendered when the actions are loaded.
 */
let loadedActions: Array<ActionDefinition> = [];

export const getActions = (): Array<ActionDefinition> => loadedActions;

export const setActions = (actions: Array<ActionDefinition>): void => { loadedActions = actions; };

/** Definition of a condition (evaluator), or null if it is not in EVALUATORS (e.g. provided by another app). */
export const findEvaluator = (className: string): ActionDefinition | null => {
  return EVALUATORS.find((b) => b.className == className) ?? null;
};

/** Definition of an action, or null if it is not registered (or actions are not loaded yet). */
export const findAction = (className: string): ActionDefinition | null => {
  return getActions().find((b) => b.className == className) ?? null;
};

/** Returns item's arguments as a plain object (PHP may serialize an empty object as []). */
export const argumentsOf = (item: RuleItem): any => {
  const a = item?.arguments;
  return (a && typeof a === 'object' && !Array.isArray(a)) ? a : {};
};

/** Default values of arguments of a new condition or action. */
const defaultArguments = (action: ActionDefinition): any => {
  const args: any = {};
  action.arguments.forEach((arg) => { args[arg.name] = arg.defaultValue ?? ''; });
  return args;
};

/** Creates a new condition with default argument values. */
export const createCondition = (evaluator: ActionDefinition): RuleItem => {
  return { evaluator: evaluator.className, arguments: defaultArguments(evaluator) };
};

/** Creates a new action with default argument values. */
export const createAction = (action: ActionDefinition): RuleItem => {
  return { action: action.className, arguments: defaultArguments(action) };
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

/** Summary of a configured condition or action. A template summary has `{name}` placeholders for arguments. */
export const renderSummary = (action: ActionDefinition, args: any, t: (s: string) => string): string => {
  if (typeof action.summary === 'function') return action.summary(args, t);
  const template = action.summary || action.title;
  return template.replace(/\{([A-Za-z0-9_]+)\}/g, (match: string, name: string) => {
    return formatArgumentValue(action.arguments.find((a) => a.name == name), args?.[name], t);
  });
};

/** Summary of a condition or action of an unknown class: short name of the class and the arguments. */
const summarizeUnknownClass = (className: string, item: RuleItem, t: (s: string) => string): string => {
  const shortName = String(className).split('\\').pop();
  return (shortName ? shortName : t('(no class selected)')) + ' ' + JSON.stringify(argumentsOf(item));
};

/** Human readable one-line summary of a condition. */
export const summarizeCondition = (item: RuleItem, t: (s: string) => string): string => {
  const className = item?.evaluator ?? '';
  const action = findEvaluator(className);
  return action ? renderSummary(action, argumentsOf(item), t) : summarizeUnknownClass(className, item, t);
};

/**
 * Human readable one-line summary of an action, from the summary of the action registered in PHP.
 */
export const summarizeAction = (item: RuleItem, t: (s: string) => string): string => {
  const className = item?.action ?? '';
  const action = findAction(className);
  return action ? renderSummary(action, argumentsOf(item), t) : summarizeUnknownClass(className, item, t);
};
