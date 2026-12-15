<?php

namespace Hubleto\App\Community\Automat\Services;

use Hubleto\App\Community\Automat\Models\Automat;
use Hubleto\Framework\Interfaces\AppInterface;
use Hubleto\Framework\Interfaces\EventListenerInterface;

/**
 * Registry of triggers, actions and examples of automats and helpers for loading automats.
 *
 * Apps register their triggers, actions and examples in the class Integrations\Automat of the app (AppName/Integrations/Automat.php).
 * Its init() is called only when the Automat app needs them (see getTriggers(), getActions() and getExamples()), e.g.:
 *
 *   $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);
 *   $automatIntegrations->addTrigger($this->app, [ 'trigger' => ..., 'listener' => ..., ... ]);
 *   $automatIntegrations->addAction($this->app, [ 'action' => ..., ... ]);
 *   $automatIntegrations->addExample($this->app, [ 'name' => ..., ... ]);
 *
 * The listener of a trigger must be registered in every request, so that it handles the event. Apps register it
 * in Loader::init(), together with other event listeners:
 *
 *   $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class)->addTriggerListener(OnWorksheetAdded::TRIGGER, OnWorksheetAdded::class);
 *
 * All texts must be translated.
 */
class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  /** Triggers registered by addTrigger(), keyed by the trigger name. */
  protected array $triggers = [];

  /** Actions registered by addAction(). */
  protected array $actions = [];

  /** Examples registered by addExample(). */
  protected array $examples = [];

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void
  {
  }

  /**
   * Loads integrations of all enabled apps with the Automat app (their Integrations\Automat classes).
   * Called by getters before they read registered items.
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void
  {
    $this->appManager()->initIntegrations('Automat');
  }

  /**
   * Registers a trigger (event) which can start automats. Called from Integrations\Automat::init() of the app.
   * Triggers with a missing listener class or listener method are skipped (and logged).
   * The listener itself is registered by addTriggerListener().
   *
   * The trigger is an array:
   *   - trigger: name of the event, e.g. 'onWorksheetAdded'. The app fires it with
   *     `$this->eventManager()->fire('onWorksheetAdded', [ ... ])`.
   *   - listener: class handling the event (Automats/Triggers/*.php). It must implement
   *     \Hubleto\Framework\Interfaces\EventListenerInterface, have a public method with the name of the trigger
   *     and run automats with \Hubleto\App\Community\Automat\Services\Runner::run().
   *   - title, icon (Font Awesome), description: shown when selecting the trigger and in the help.
   *   - summary: text of the WHEN line in the plain-words summary of an automat, e.g. 'any user signs in'.
   *   - recordModelSelectable: if true, the user can limit the automat to a record model (only for generic triggers).
   *   - model: class of the "saved record" the trigger passes to conditions and actions (`updatedRecord`).
   *     Fields of this model are offered in "Field" arguments.
   *   - fields: fixed list of fields of the "saved record" ([ [ 'value' => 'email', 'label' => 'Email' ], ... ]).
   *     Use instead of `model` when the saved record is not a record of a model (e.g. profile of a signed-in user).
   *   - arguments: data passed to conditions and actions in addition to `updatedModel`, `updatedRecord`
   *     and `automat` ([ [ 'name' => 'signIn', 'description' => '...' ], ... ]).
   *   - noConditionsText: shown in the Conditions tab when the automat has no conditions.
   *
   * @param AppInterface $app App providing the trigger.
   * @param array $item Definition of the trigger.
   *
   * @return void
   */
  public function addTrigger(AppInterface $app, array $item): void
  {
    $trigger = (string) ($item['trigger'] ?? '');
    $listener = (string) ($item['listener'] ?? '');

    if ($trigger == '' || !class_exists($listener) || !method_exists($listener, $trigger)) {
      $this->logger()->warning('Automat: trigger "' . $trigger . '" skipped, its listener "' . $listener . '" does not exist or has no method "' . $trigger . '".');
      return;
    }

    $fields = null;
    if (is_array($item['fields'] ?? null)) {
      $fields = [];
      foreach ($item['fields'] as $field) {
        if (!is_array($field) || empty($field['value'])) continue;
        $fields[] = [
          'value' => (string) $field['value'],
          'label' => (string) ($field['label'] ?? $field['value']),
          'relation' => str_contains((string) $field['value'], '.'),
        ];
      }
    }

    $arguments = [];
    foreach ((array) ($item['arguments'] ?? []) as $argument) {
      if (!is_array($argument) || empty($argument['name'])) continue;
      $arguments[] = [
        'name' => (string) $argument['name'],
        'description' => (string) ($argument['description'] ?? ''),
      ];
    }

    $this->triggers[$trigger] = [
      'trigger' => $trigger,
      'listener' => $listener,
      'app' => (string) ($app->manifest['name'] ?? ''),
      'title' => (string) ($item['title'] ?? $trigger),
      'icon' => (string) ($item['icon'] ?? 'fas fa-bolt'),
      'description' => (string) ($item['description'] ?? ''),
      'summary' => (string) ($item['summary'] ?? ($item['title'] ?? $trigger)),
      'recordModelSelectable' => (bool) ($item['recordModelSelectable'] ?? false),
      'model' => (string) ($item['model'] ?? ''),
      'fields' => $fields,
      'arguments' => $arguments,
      'noConditionsText' => (string) ($item['noConditionsText'] ?? ''),
    ];
  }

  /**
   * Registers the listener of a trigger in the event manager, so that the trigger starts automats.
   * Called from Loader::init() of the app providing the trigger (in every request).
   * Listeners are registered only when the Automat app is enabled.
   *
   * @param string $trigger Name of the trigger (event), e.g. 'onWorksheetAdded'.
   * @param string $listenerClass Class handling the event (Automats/Triggers/*.php), see addTrigger().
   *
   * @return void
   */
  public function addTriggerListener(string $trigger, string $listenerClass): void
  {
    // Automats are stored by the Automat app. Without it, there is nothing to run.
    if (!$this->appManager()->getApp(\Hubleto\App\Community\Automat\Loader::class)) return;

    try {
      $listenerObj = $this->getService($listenerClass);
      if (!($listenerObj instanceof EventListenerInterface)) {
        throw new \Exception('the listener does not implement EventListenerInterface.');
      }
      $this->eventManager()->addEventListener($trigger, $listenerObj);
    } catch (\Throwable $e) {
      $this->logger()->warning('Automat: listener of the trigger "' . $trigger . '" could not be registered: ' . $e->getMessage());
    }
  }

  /**
   * Returns triggers registered by addTrigger(), keyed by the trigger name.
   * See addTrigger() for the format of a trigger definition.
   *
   * @return array<string, array>
   */
  public function getTriggers(): array
  {
    $this->lazyLoadIntegrations();
    return $this->triggers;
  }

  /**
   * Registers an action which can be used in automats. Actions are loaded by the `automats/api/get-actions` API
   * and offered in the Actions tab of the automat form.
   *
   * The action is an array:
   *   - action: class of the action, must implement \Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface.
   *   - title, icon (Font Awesome), description: shown when selecting the action and in the help.
   *   - arguments: list of arguments configured by the user. Each argument:
   *       - name, title
   *       - type: 'text' (default), 'select' (with `options` [ value => label ]), 'field' (field of the saved record,
   *         `fieldScope` 'own' excludes fields of related records), 'fieldValue' (value for the field selected in the
   *         argument named in `fieldArgument`; the input depends on the type of the field: yes/no, number, date,
   *         enum values, lookup, ...), 'user' (ID of a user, empty = the user who triggered the automat),
   *         'userSelect' (ID of a user selected with the standard user selector, empty = no user),
   *         'lookup' (ID of a record of the model in `lookupModel`, e.g. \Hubleto\App\Community\Mail\Models\Account::class) or
   *         'workflowStepTag' (tag of a workflow step selected with the workflow selector)
   *       - defaultValue: prefilled value of a new action.
   *       - emptyText: shown in the summary when the argument is empty.
   *       - placeholder, hint
   *   - summary: one-line description of a configured action. `{name}` is replaced with the value of the argument.
   *   - editorComponent: optional name of a React component which edits the arguments of the action instead of
   *     the generic editor generated from `arguments`, e.g. 'WorkflowSetWorkflowActionEditor'. The app registers
   *     the component in its Loader.tsx with globalThis.hubleto.registerReactComponent(). The component gets
   *     props { definition, value, readonly, onChange } (see AutomatActionEditorProps in Automat/Components/FC/Interfaces.tsx)
   *     and calls onChange() with the new arguments object. If the component is not registered, the generic editor is used.
   *
   * @param AppInterface $app App providing the action.
   * @param array $item Definition of the action.
   *
   * @return void
   */
  public function addAction(AppInterface $app, array $item): void
  {
    $item['app'] = (string) ($app->manifest['name'] ?? '');
    $this->actions[] = $item;
  }

  /**
   * Returns actions registered by addAction(). Each action contains also `app` (name of the app providing it).
   * See addAction() for the format of an action definition.
   *
   * @return array
   */
  public function getActions(): array
  {
    $this->lazyLoadIntegrations();
    return $this->actions;
  }

  /**
   * Registers an example of an automat, shown in the "Examples" tab of the automat form
   * (loaded by the `automats/api/get-examples` API).
   *
   * The example is an array:
   *   - name, title, description
   *   - trigger: name of the trigger (see addTrigger()), default is 'onModelAfterUpdate'
   *   - model: record model class, '' = any
   *   - conditions: [ ['evaluator' => class, 'arguments' => [...]], ... ]
   *   - actions: [ ['action' => class, 'arguments' => [...]], ... ]
   *
   * @param AppInterface $app App providing the example.
   * @param array $item Definition of the example.
   *
   * @return void
   */
  public function addExample(AppInterface $app, array $item): void
  {
    $item['app'] = (string) ($app->manifest['name'] ?? '');
    $this->examples[] = $item;
  }

  /**
   * Returns examples registered by addExample(). Each example contains also `app` (name of the app providing it).
   * See addExample() for the format of an example.
   *
   * @return array
   */
  public function getExamples(): array
  {
    $this->lazyLoadIntegrations();
    return $this->examples;
  }

  /**
   * Returns enabled automats for given trigger, ordered by execution order.
   *
   * If $forModel is given, only automats without record model and automats for this
   * record model (fully qualified model class name) are returned.
   *
   * @param string $forTrigger
   * @param string $forModel
   *
   * @return array
   */
  public static function getAutomats(string $forTrigger, string $forModel = ''): array
  {
    $hubleto = \Hubleto\Erp\Loader::getGlobalApp();

    /** @var Automat */
    $mAutomat = $hubleto->getService(Automat::class);

    $query = $mAutomat->record
      ->where('trigger', $forTrigger)
      ->where('is_enabled', 1)
    ;

    if ($forModel != '') {
      $query->where(function ($q) use ($forModel) {
        $q->whereNull('model')->orWhere('model', '')->orWhere('model', $forModel);
      });
    }

    $automats = $query->orderBy('execution_order')->get()->toArray();

    foreach ($automats as $key => $automat) {
      $automats[$key]['conditions'] = self::normalizeRuleList(self::decodeRuleList($automat['conditions'] ?? null), 'evaluator');
      $automats[$key]['actions'] = self::normalizeRuleList(self::decodeRuleList($automat['actions'] ?? null), 'action');
    }

    return $automats;
  }

  /**
   * Decodes value of `conditions` or `actions` column.
   *
   * @param mixed $value
   *
   * @return array
   */
  public static function decodeRuleList(mixed $value): array
  {
    if (is_array($value)) return $value;
    if (!is_string($value) || $value === '') return [];
    $decoded = @json_decode($value, true);
    return is_array($decoded) ? $decoded : [];
  }

  /**
   * Normalizes class names in a list of conditions or actions.
   *
   * @param array $items
   * @param string $classKey 'evaluator' for conditions, 'action' for actions
   *
   * @return array
   */
  public static function normalizeRuleList(array $items, string $classKey): array
  {
    foreach ($items as $key => $item) {
      if (
        is_array($item)
        && is_string($item[$classKey] ?? null)
        && class_exists($item[$classKey] ?? '')
      ) {
        $items[$key][$classKey] = $item[$classKey];
      }
    }
    return $items;
  }
}
