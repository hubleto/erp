<?php

namespace Hubleto\App\Community\Automat\Services;

use Hubleto\App\Community\Automat\Models\Automat;

class Manager extends \Hubleto\Erp\Core
{

  /** Triggers collected from Extendibles/AutomatTriggers.php of enabled apps. See getTriggers(). */
  protected ?array $triggers = null;

  /**
   * Returns triggers provided by enabled apps as `Extendibles/AutomatTriggers`, keyed by the trigger name.
   * Triggers with a missing listener class or listener method are skipped (and logged).
   *
   * See Extendibles/AutomatTriggers.php of the Automat app for the format of a trigger definition.
   *
   * @return array<string, array>
   */
  public function getTriggers(): array
  {
    if ($this->triggers !== null) return $this->triggers;

    $this->triggers = [];

    $items = $this->appManager()->getCommunityApp('Automat')?->collectExtendibles('AutomatTriggers') ?? [];

    foreach ($items as $item) {
      if (!is_array($item)) continue;

      $trigger = (string) ($item['trigger'] ?? '');
      $listener = (string) ($item['listener'] ?? '');

      if ($trigger == '' || !class_exists($listener) || !method_exists($listener, $trigger)) {
        $this->logger()->warning('Automat: trigger "' . $trigger . '" skipped, its listener "' . $listener . '" does not exist or has no method "' . $trigger . '".');
        continue;
      }

      // App namespace = first 4 parts of the class (5 for external apps). getApp() returns only enabled apps.
      $parts = explode('\\', trim($listener, '\\'));
      $app = $this->appManager()->getApp(implode('\\', array_slice($parts, 0, ($parts[2] ?? '') == 'External' ? 5 : 4)));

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
        'app' => (string) ($app?->manifest['name'] ?? ''),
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

    return $this->triggers;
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
