/**
 * Catalog of building blocks available in automats.
 *
 * Each condition (evaluator) and action is identified by a fully qualified PHP class name.
 * The PHP side (EventListeners/WorkflowAutomat.php) instantiates the class and passes
 * `arguments` to it, together with `updatedModel` and `updatedRecord`.
 */

const NS = 'Hubleto\\App\\Community\\Automat\\Automats\\';

export const CLASS_RECORD_COMPARE = NS + 'Evaluators\\RecordCompare';
export const CLASS_WORKFLOW_COMPARE = NS + 'Evaluators\\WorkflowCompare';
export const CLASS_UPDATE_RECORD = NS + 'Actions\\UpdateRecord';
export const CLASS_SET_WORKFLOW = NS + 'Actions\\SetWorkflow';
export const CLASS_LOG_MESSAGE = NS + 'Actions\\LogMessage';

export type RuleKind = 'condition' | 'action';

export interface ArgumentDefinition {
  name: string,
  title: string,
  type?: 'text' | 'select',
  options?: { [value: string]: string },
  defaultValue?: string,
  placeholder?: string,
  hint?: string,
}

export interface BlockDefinition {
  className: string,
  title: string,
  icon: string,
  description: string,
  arguments: Array<ArgumentDefinition>,
  /** Returns a short, human readable description of the configured block. */
  summary: (args: any, t: (s: string) => string) => string,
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

export const EVALUATORS: Array<BlockDefinition> = [
  {
    className: CLASS_RECORD_COMPARE,
    title: 'Field of the saved record',
    icon: 'fas fa-equals',
    description: 'Compares a field of the saved record with a value you enter. '
      + 'Use the database column name (e.g. is_closed, price). '
      + 'Related records are reached with UPPERCASE names and a dot, e.g. CUSTOMER.name (max. 2 dots).',
    arguments: [
      { name: 'column', title: 'Field', placeholder: 'e.g. is_closed, price, CUSTOMER.name' },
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
      { name: 'tagIs', title: 'Step tag is', placeholder: 'e.g. deal-won' },
      { name: 'tagIsNot', title: 'Step tag is not', placeholder: 'e.g. deal-lost' },
    ],
    summary: (a, t) => {
      const parts: Array<string> = [];
      if (a.tagIs) parts.push(t('workflow step is') + ' "' + a.tagIs + '"');
      if (a.tagIsNot) parts.push(t('workflow step is not') + ' "' + a.tagIsNot + '"');
      return parts.length > 0 ? parts.join(' ' + t('and') + ' ') : t('record is in any workflow step');
    },
  },
];

export const ACTIONS: Array<BlockDefinition> = [
  {
    className: CLASS_UPDATE_RECORD,
    title: 'Set a field of the saved record',
    icon: 'fas fa-pen',
    description: 'Writes a value into a field (database column) of the saved record, e.g. set is_closed to 1.',
    arguments: [
      { name: 'column', title: 'Field', placeholder: 'e.g. is_closed' },
      { name: 'value', title: 'New value', placeholder: 'e.g. 1', hint: 'Use 1 / 0 for yes / no fields.' },
    ],
    summary: (a, t) => t('set field') + ' "' + show(a.column) + '" ' + t('to') + ' "' + show(a.value) + '"',
  },
  {
    className: CLASS_SET_WORKFLOW,
    title: 'Move record to a workflow step',
    icon: 'fas fa-forward-step',
    description: 'Moves the saved record to the step with the given tag. '
      + 'The step is looked up in the workflow the record already uses; if there is no such step, nothing happens.',
    arguments: [
      { name: 'tag', title: 'Step tag', placeholder: 'e.g. order-paid' },
    ],
    summary: (a, t) => t('move record to workflow step') + ' "' + show(a.tag) + '"',
  },
  {
    className: CLASS_LOG_MESSAGE,
    title: 'Write a message to the log',
    icon: 'fas fa-file-lines',
    description: 'Writes a message to the application log. Handy for testing that an automat fires before adding real actions.',
    arguments: [
      { name: 'message', title: 'Message', placeholder: 'e.g. Big deal was updated' },
    ],
    summary: (a, t) => t('write to log') + ': "' + show(a.message) + '"',
  },
];

export const classKeyFor = (kind: RuleKind): 'evaluator' | 'action' => (kind == 'condition' ? 'evaluator' : 'action');

export const catalogFor = (kind: RuleKind): Array<BlockDefinition> => (kind == 'condition' ? EVALUATORS : ACTIONS);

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

/** Human readable one-line summary of a condition or action. */
export const summarizeItem = (kind: RuleKind, item: RuleItem, t: (s: string) => string): string => {
  const className = item?.[classKeyFor(kind)] ?? '';
  const block = findBlock(kind, className);
  if (block) return block.summary(argumentsOf(item), t);
  const shortName = String(className).split('\\').pop();
  return (shortName ? shortName : t('(no class selected)')) + ' ' + JSON.stringify(argumentsOf(item));
};

export const MODEL_DEAL = 'Hubleto\\App\\Community\\Deals\\Models\\Deal';

export interface AutomatExample {
  /** Record model (fully qualified model class name) the example is meant for. */
  model: string,
  name: string,
  title: string,
  description: string,
  conditions: Array<RuleItem>,
  actions: Array<RuleItem>,
}

export const EXAMPLES: Array<AutomatExample> = [
  {
    name: 'Close won deals',
    model: MODEL_DEAL,
    title: 'Close a deal when it is won',
    description: 'When a deal is moved to the "WON" step, it is automatically marked as closed.',
    conditions: [
      { evaluator: CLASS_WORKFLOW_COMPARE, arguments: { tagIs: 'deal-won' } },
    ],
    actions: [
      { action: CLASS_UPDATE_RECORD, arguments: { column: 'is_closed', value: '1' } },
    ],
  },
  {
    name: 'Close lost deals',
    model: MODEL_DEAL,
    title: 'Close a deal when it is lost',
    description: 'When a deal is moved to the "LOST" step, it is automatically marked as closed.',
    conditions: [
      { evaluator: CLASS_WORKFLOW_COMPARE, arguments: { tagIs: 'deal-lost' } },
    ],
    actions: [
      { action: CLASS_UPDATE_RECORD, arguments: { column: 'is_closed', value: '1' } },
    ],
  },
  {
    name: 'Move closed deals to LOST',
    model: MODEL_DEAL,
    title: 'Move a deal closed without a result to the "LOST" step',
    description: 'When somebody closes a deal which is neither won nor lost, the deal is moved to the "LOST" step. '
      + 'Shows how several conditions are combined: all three must be met.',
    conditions: [
      { evaluator: CLASS_RECORD_COMPARE, arguments: { column: 'is_closed', operator: '=', value: '1' } },
      { evaluator: CLASS_WORKFLOW_COMPARE, arguments: { tagIsNot: 'deal-won' } },
      { evaluator: CLASS_WORKFLOW_COMPARE, arguments: { tagIsNot: 'deal-lost' } },
    ],
    actions: [
      { action: CLASS_SET_WORKFLOW, arguments: { tag: 'deal-lost' } },
    ],
  },
  {
    name: 'Log big deals',
    model: MODEL_DEAL,
    title: 'Log every update of a big deal in the contracting step',
    description: 'Combines two conditions (both must be met) and only writes to the log. '
      + 'A safe way to try how automats work.',
    conditions: [
      { evaluator: CLASS_WORKFLOW_COMPARE, arguments: { tagIs: 'deal-contracting' } },
      { evaluator: CLASS_RECORD_COMPARE, arguments: { column: 'price_excl_vat', operator: '>=', value: '10000' } },
    ],
    actions: [
      { action: CLASS_LOG_MESSAGE, arguments: { message: 'Big deal in contracting was updated.' } },
    ],
  },
];
