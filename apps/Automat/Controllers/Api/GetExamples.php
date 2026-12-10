<?php

namespace Hubleto\App\Community\Automat\Controllers\Api;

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

    foreach ($items as $item) {
      if (!is_array($item)) continue;

      // The app is derived from the record model of the example, or from its first action.
      // App namespace = first 4 parts of the class (5 for external apps). getApp() returns only enabled apps.
      // Examples for record models of apps which are not enabled are skipped.
      $model = (string) ($item['model'] ?? '');
      $parts = explode('\\', trim($model != '' ? $model : (string) ($item['actions'][0]['action'] ?? ''), '\\'));
      $app = $this->appManager()->getApp(implode('\\', array_slice($parts, 0, ($parts[2] ?? '') == 'External' ? 5 : 4)));
      if ($model != '' && !$app) continue;
      $appName = (string) ($app?->manifest['name'] ?? '');

      $example = [
        'app' => $appName,
        'name' => (string) ($item['name'] ?? ''),
        'title' => (string) ($item['title'] ?? ''),
        'description' => (string) ($item['description'] ?? ''),
        'trigger' => (string) ($item['trigger'] ?? 'onModelAfterUpdate'),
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
