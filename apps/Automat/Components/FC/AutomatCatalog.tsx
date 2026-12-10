/**
 * Catalog of building blocks available in automats.
 *
 * Each condition (evaluator) and action is identified by a fully qualified PHP class name.
 * The PHP side (EventListeners/WorkflowAutomat.php) instantiates the class and passes
 * `arguments` to it, together with arguments added by the trigger:
 *   - onModelAfterUpdate: `updatedModel`, `updatedRecord`
 *   - onAfterUserSignIn: `user` = profile from AuthProvider::normalizeUserProfile() (also passed
 *     as `updatedRecord`, with `updatedModel` = User), `signIn` = { datetime, ip, userAgent }
 *   - always: `automat` = { id, name, trigger }
 */

const NS = 'Hubleto\\App\\Community\\Automat\\Automats\\';

export const CLASS_RECORD_COMPARE = NS + 'Evaluators\\RecordCompare';
export const CLASS_WORKFLOW_COMPARE = NS + 'Evaluators\\WorkflowCompare';
export const CLASS_UPDATE_RECORD = NS + 'Actions\\UpdateRecord';
export const CLASS_SET_WORKFLOW = NS + 'Actions\\SetWorkflow';
export const CLASS_LOG_MESSAGE = NS + 'Actions\\LogMessage';
export const CLASS_SEND_EMAIL_TO_ADMINISTRATOR = NS + 'Actions\\SendEmailToAdministrator';
export const CLASS_CREATE_NOTIFICATION = NS + 'Actions\\CreateNotification';
export const CLASS_CREATE_TASK = NS + 'Actions\\CreateTask';
export const CLASS_ADD_CALENDAR_EVENT = NS + 'Actions\\AddCalendarEvent';

export const TRIGGER_ON_MODEL_AFTER_UPDATE = 'onModelAfterUpdate';
export const TRIGGER_ON_AFTER_USER_SIGN_IN = 'onAfterUserSignIn';

export type RuleKind = 'condition' | 'action';

export interface ArgumentDefinition {
  name: string,
  title: string,
  /**
   * 'field' = field (column) of the record. Rendered as a select when the list of fields is known
   * (record model is selected or trigger provides a fixed set of fields), otherwise as a text input.
   * 'user' = ID of a user, selected from active users. Empty = the user who triggered the automat.
   */
  type?: 'text' | 'select' | 'field' | 'user',
  /** For type 'field': 'all' includes fields of related records (CUSTOMER.name), 'own' does not. */
  fieldScope?: 'all' | 'own',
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
  /** If true, user can add any number of additional (arbitrary) arguments as key-value pairs. */
  allowExtraArguments?: boolean,
  /** Returns a short, human readable description of the configured block. */
  summary: (args: any, t: (s: string) => string) => string,
}

/** A field (column) which can be used in "Field" arguments. */
export interface FieldOption {
  value: string,
  label: string,
  type?: string,
  relation?: boolean,
}

/**
 * Fields of the signed-in user available for the onAfterUserSignIn trigger.
 * Keys of the profile returned by AuthProvider::normalizeUserProfile() (Auth app).
 */
export const USER_SIGN_IN_FIELDS: Array<FieldOption> = [
  { value: 'id', label: 'User ID (id)' },
  { value: 'login', label: 'Login (login)' },
  { value: 'email', label: 'Email (email)' },
  { value: 'first_name', label: 'First name (first_name)' },
  { value: 'last_name', label: 'Last name (last_name)' },
  { value: 'type', label: 'Type (type): 1 = Administrator, 2 = Chief Officer, 3 = Manager, 4 = Employee, 5 = Assistant, 6 = External' },
  { value: 'position', label: 'Position (position)' },
  { value: 'language', label: 'Language (language)' },
  { value: 'timezone', label: 'Timezone (timezone)' },
  { value: 'id_active_company', label: 'Active company ID (id_active_company)' },
  { value: 'ACTIVE_COMPANY.name', label: 'Active company > Name (ACTIVE_COMPANY.name)', relation: true },
  { value: 'is_active', label: 'Active (is_active)' },
  { value: 'password_last_change', label: 'Last password change (password_last_change)' },
];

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
      { name: 'column', title: 'Field', type: 'field', fieldScope: 'own', placeholder: 'e.g. is_closed' },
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
  {
    className: CLASS_SEND_EMAIL_TO_ADMINISTRATOR,
    title: 'Send email to administrator',
    icon: 'fas fa-envelope',
    description: 'Sends a notification email to all active users of type Administrator. '
      + 'The email lists the arguments entered below and the data provided by the trigger in simple tables '
      + '(the saved record, or the signed-in user and sign-in details). Requires SMTP to be configured.',
    arguments: [
      { name: 'subject', title: 'Subject', placeholder: 'e.g. A user signed in', hint: 'Optional. Default is "Automat notification".' },
    ],
    allowExtraArguments: true,
    summary: (a, t) => t('send email to administrator') + (a.subject ? ': "' + a.subject + '"' : ''),
  },
  {
    className: CLASS_CREATE_NOTIFICATION,
    title: 'Create a notification',
    icon: 'fas fa-bell',
    description: 'Creates a notification in the Notifications app for a user, with a link to the saved record. '
      + 'The notification is sent from the user who saved the record, so nobody is notified about their own changes.',
    arguments: [
      { name: 'recipientField', title: 'User field', type: 'field', fieldScope: 'own', defaultValue: 'id_owner', placeholder: 'e.g. id_owner, id_manager', hint: 'Field of the saved record with the user to notify.' },
      { name: 'idRecipient', title: 'User ID', placeholder: 'e.g. 1', hint: 'Optional. Notify this user too (or instead, if "User field" is empty).' },
      { name: 'subject', title: 'Subject', placeholder: 'e.g. Deal was won', hint: 'Optional. Default is "Automat notification".' },
      { name: 'body', title: 'Text', placeholder: 'e.g. Please prepare the contract.', hint: 'Optional. Default is the name of the automat.' },
    ],
    summary: (a, t) => {
      const to: Array<string> = [];
      if (a.recipientField) to.push(t('user in field') + ' "' + a.recipientField + '"');
      if (a.idRecipient) to.push(t('user') + ' #' + a.idRecipient);
      return t('notify') + ' ' + (to.length > 0 ? to.join(' ' + t('and') + ' ') : '?') + (a.subject ? ': "' + a.subject + '"' : '');
    },
  },
  {
    className: CLASS_CREATE_TASK,
    title: 'Create a task',
    icon: 'fas fa-list-check',
    description: 'Creates a task in the Tasks app. Developer and tester are the user who triggered the automat '
      + '(saved the record or signed in), unless you select other users. A link to the saved record is added to the description of the task.',
    arguments: [
      { name: 'title', title: 'Title', placeholder: 'e.g. Prepare the contract', hint: 'Optional. Default is "Follow up: <name of the automat>".' },
      { name: 'description', title: 'Description', placeholder: 'e.g. Send the contract to the customer.' },
      { name: 'deadlineInDays', title: 'Deadline in days', placeholder: '7', hint: 'Optional. Number of days from today. Default is 7.' },
      { name: 'idDeveloper', title: 'Developer', type: 'user', hint: 'Optional. Default is the user who triggered the automat.' },
      { name: 'idTester', title: 'Tester', type: 'user', hint: 'Optional. Default is the user who triggered the automat.' },
    ],
    summary: (a, t) => t('create a task') + (a.title ? ' "' + a.title + '"' : '')
      + ' ' + t('for') + ' ' + userLabel(a.idDeveloper, t)
      + ', ' + t('tested by') + ' ' + userLabel(a.idTester, t)
      + ', ' + t('deadline in') + ' ' + (a.deadlineInDays === undefined || a.deadlineInDays === '' ? '7' : a.deadlineInDays) + ' ' + t('days'),
  },
  {
    className: CLASS_ADD_CALENDAR_EVENT,
    title: 'Add a calendar event',
    icon: 'fas fa-calendar-plus',
    description: 'Adds an all-day event to the calendar (Calendar app). The responsible user is the user who triggered the automat '
      + '(saved the record or signed in), unless you select another user. A link to the saved record is added to the description of the event.',
    arguments: [
      { name: 'subject', title: 'Subject', placeholder: 'e.g. Call the customer', hint: 'Optional. Default is "Follow up: <name of the automat>".' },
      { name: 'description', title: 'Description', placeholder: 'e.g. Ask about the offer.' },
      { name: 'daysFromNow', title: 'Days from now', placeholder: '0', hint: 'Optional. Number of days from today to the day of the event. Default is 0 (today).' },
      { name: 'idResponsible', title: 'Responsible', type: 'user', hint: 'Optional. Default is the user who triggered the automat.' },
    ],
    summary: (a, t) => t('add calendar event') + (a.subject ? ' "' + a.subject + '"' : '')
      + ' ' + t('for') + ' ' + userLabel(a.idResponsible, t)
      + ', ' + (!a.daysFromNow || a.daysFromNow == '0' ? t('today') : t('in') + ' ' + a.daysFromNow + ' ' + t('days')),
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

/**
 * Example of an automat, as returned by the `automats/api/get-examples` API.
 * Examples are provided by apps in `Extendibles/AutomatExamples.php`. Texts are already translated.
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
