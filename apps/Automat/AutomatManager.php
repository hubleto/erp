<?php

namespace Hubleto\App\Community\Automat;

use Hubleto\App\Community\Automat\Models\Automat;

class AutomatManager extends \Hubleto\Erp\Core
{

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
   * Collects items of the given extendible (e.g. 'AutomatActions', 'AutomatExamples') from all enabled apps.
   * Like App::collectExtendibles(), but each item is returned with the app which provides it
   * and errors are logged.
   *
   * @param string $extendibleName
   *
   * @return array<int, array{app: \Hubleto\Framework\Interfaces\AppInterface, item: array}>
   */
  public function collectExtendibleItems(string $extendibleName): array
  {
    $result = [];

    foreach ($this->appManager()->getEnabledApps() as $app) {
      $extendibleClass = $app->namespace . '\\Extendibles\\' . $extendibleName;
      if (!class_exists($extendibleClass)) continue;

      try {
        $extendible = $this->getService($extendibleClass);
        if (!($extendible instanceof \Hubleto\Framework\Extendible)) continue;
        $extendible->app = $app;
        $items = $extendible->getItems();
      } catch (\Throwable $e) {
        $this->logger()->warning('Automat: loading ' . $extendibleClass . ' failed: ' . $e->getMessage());
        continue;
      }

      foreach ($items as $item) {
        if (is_array($item)) $result[] = ['app' => $app, 'item' => $item];
      }
    }

    return $result;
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
