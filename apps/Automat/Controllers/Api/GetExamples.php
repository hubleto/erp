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

    // Like App::collectExtendibles('AutomatExamples'), but the name of the app is added to each example.
    foreach ($this->appManager()->getEnabledApps() as $app) {
      $extendibleClass = $app->namespace . '\\Extendibles\\AutomatExamples';
      if (!class_exists($extendibleClass)) continue;

      try {
        $extendible = $this->getService($extendibleClass);
        if (!($extendible instanceof \Hubleto\Framework\Extendible)) continue;
        $extendible->app = $app;
        $items = $extendible->getItems();
      } catch (\Throwable $e) {
        $this->logger()->warning('Automat: loading examples from ' . $extendibleClass . ' failed: ' . $e->getMessage());
        continue;
      }

      $appName = (string) ($app->manifest['name'] ?? '');

      foreach ($items as $item) {
        if (!is_array($item)) continue;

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
    }

    return [ 'status' => 'success', 'examples' => $examples ];
  }

}
