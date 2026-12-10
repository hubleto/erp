<?php

namespace Hubleto\App\Community\Automat\Controllers\Api;

use Hubleto\App\Community\Automat\AutomatManager;
use Hubleto\App\Community\Automat\Automats\Triggers\OnModelAfterUpdate;

/**
 * Returns examples of automats provided by enabled apps as `Extendibles/AutomatExamples`.
 *
 * Request: automats/api/get-examples?q=deal
 * Response: { status: 'success', examples: [ { app, name, title, description, trigger, model, conditions, actions }, ... ] }
 *
 * Search (`q`) is case-insensitive and looks into the app name, name, title and description of examples.
 */
class GetExamples extends \Hubleto\Erp\Controllers\ApiController
{

  public function response(): array
  {
    $query = mb_strtolower(trim($this->router()->urlParamAsString('q')));

    $examples = [];

    $items = $this->appManager()->getCommunityApp('Automat')?->collectExtendibles('AutomatExamples') ?? [];

    $triggers = $this->getService(AutomatManager::class)->getTriggers();

    foreach ($items as $item) {
      if (!is_array($item)) continue;

      // Examples for triggers which are not available (their app is not enabled) are skipped.
      $trigger = (string) ($item['trigger'] ?? OnModelAfterUpdate::TRIGGER);
      if (!isset($triggers[$trigger])) continue;

      // The app is derived from the record model of the example. Without a record model, the app of the trigger is used.
      // App namespace = first 4 parts of the class (5 for external apps). getApp() returns only enabled apps.
      // Examples for record models of apps which are not enabled are skipped.
      $model = (string) ($item['model'] ?? '');
      if ($model != '') {
        $parts = explode('\\', trim($model, '\\'));
        $app = $this->appManager()->getApp(implode('\\', array_slice($parts, 0, ($parts[2] ?? '') == 'External' ? 5 : 4)));
        if (!$app) continue;
        $appName = (string) ($app->manifest['name'] ?? '');
      } else {
        $appName = $triggers[$trigger]['app'];
      }

      $example = [
        'app' => $appName,
        'name' => (string) ($item['name'] ?? ''),
        'title' => (string) ($item['title'] ?? ''),
        'description' => (string) ($item['description'] ?? ''),
        'trigger' => $trigger,
        'model' => (string) ($item['model'] ?? ''),
        'conditions' => is_array($item['conditions'] ?? null) ? $item['conditions'] : [],
        'actions' => is_array($item['actions'] ?? null) ? $item['actions'] : [],
      ];

      if ($query != '') {
        $haystack = mb_strtolower($example['app'] . ' ' . $example['name'] . ' ' . $example['title'] . ' ' . $example['description']);
        if (!str_contains($haystack, $query)) continue;
      }

      $examples[] = $example;
    }

    return [ 'status' => 'success', 'examples' => $examples ];
  }

}
