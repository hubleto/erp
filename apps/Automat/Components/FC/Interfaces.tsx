/**
 * Interfaces of automats: triggers, conditions and actions, their arguments and configured items.
 * Functions and data working with them are in Catalog.tsx.
 */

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

/** Definition of an action registered by an app, or of a condition (EVALUATORS use the same structure). */
export interface ActionDefinition {
  className: string,
  /** Name of the app which provides the action (registered actions only, not EVALUATORS). */
  app?: string,
  title: string,
  icon: string,
  description: string,
  arguments: Array<ArgumentDefinition>,
  /**
   * Short, human readable description of the configured condition or action. Either a function, or a template
   * where `{name}` is replaced with the value of the argument (see renderSummary() in Catalog.tsx).
   */
  summary: string | ((args: any, t: (s: string) => string) => string),
  /**
   * Name of a React component which edits the arguments of the action (registered actions only), e.g.
   * 'WorkflowSetWorkflowActionEditor'. Registered by the app with globalThis.hubleto.registerReactComponent().
   * The component gets AutomatActionEditorProps. Empty or not registered = the generic Editors/ArgumentsEditor.
   */
  editorComponent?: string,
}

/**
 * Props of a component which edits the arguments of an action: the generic Editors/ArgumentsEditor
 * and components named in `editorComponent` of actions. The component acts as an input for the action:
 * it edits the `arguments` object of the action stored in the automat's JSON.
 */
export interface AutomatActionEditorProps {
  /** Definition of the action, as loaded from the `automats/api/get-actions` API. */
  definition: ActionDefinition,
  /** Arguments of the action (the `arguments` object of the action in the automat's JSON). */
  value: any,
  readonly: boolean,
  /** Called with the new arguments object. */
  onChange: (args: any) => void,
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

/** A configured condition ({ evaluator, arguments }) or action ({ action, arguments }) of an automat. */
export interface RuleItem {
  evaluator?: string,
  action?: string,
  arguments?: any,
}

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
