<?php

namespace Hubleto\App\Community\Automat\Controllers\Api;

use Hubleto\App\Community\Automat\AutomatManager;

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

    /** @var AutomatManager */
    $automatManager = $this->getService(AutomatManager::class);

    $examples = [];

    foreach ($automatManager->collectExtendibleItems('AutomatExamples') as $collected) {
      $item = $collected['item'];

      $example = [
        'app' => (string) ($collected['app']->manifest['name'] ?? ''),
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
