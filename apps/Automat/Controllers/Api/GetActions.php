<?php

namespace Hubleto\App\Community\Automat\Controllers\Api;

use Hubleto\App\Community\Automat\AutomatManager;
use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;

/**
 * Returns actions which can be used in automats. Actions are provided by enabled apps as `Extendibles/AutomatActions`.
 *
 * Request: automats/api/get-actions
 * Response: { status: 'success', actions: [ { className, app, title, icon, description, arguments, allowExtraArguments, summary }, ... ] }
 *
 * See Extendibles/AutomatActions.php of the Automat app for the format of an action definition.
 */
class GetActions extends \Hubleto\Erp\Controllers\ApiController
{

  const ARGUMENT_TYPES = ['text', 'select', 'field', 'user'];

  public function response(): array
  {
    /** @var AutomatManager */
    $automatManager = $this->getService(AutomatManager::class);

    $actions = [];

    foreach ($automatManager->collectExtendibleItems('AutomatActions') as $collected) {
      $item = $collected['item'];

      $className = (string) ($item['action'] ?? '');
      if (!class_exists($className) || !is_subclass_of($className, AutomatActionInterface::class)) {
        $this->logger()->warning('Automat: action "' . $className . '" provided by ' . $collected['app']->namespace . ' does not exist or does not implement AutomatActionInterface.');
        continue;
      }

      $arguments = [];
      foreach ((array) ($item['arguments'] ?? []) as $argument) {
        if (!is_array($argument) || empty($argument['name'])) continue;

        $type = (string) ($argument['type'] ?? 'text');
        $arguments[] = [
          'name' => (string) $argument['name'],
          'title' => (string) ($argument['title'] ?? $argument['name']),
          'type' => in_array($type, self::ARGUMENT_TYPES) ? $type : 'text',
          'fieldScope' => ($argument['fieldScope'] ?? 'all') == 'own' ? 'own' : 'all',
          'options' => is_array($argument['options'] ?? null) ? $argument['options'] : null,
          'defaultValue' => isset($argument['defaultValue']) ? (string) $argument['defaultValue'] : null,
          'emptyText' => isset($argument['emptyText']) ? (string) $argument['emptyText'] : null,
          'placeholder' => (string) ($argument['placeholder'] ?? ''),
          'hint' => (string) ($argument['hint'] ?? ''),
        ];
      }

      $actions[] = [
        'className' => $className,
        'app' => (string) ($collected['app']->manifest['name'] ?? ''),
        'title' => (string) ($item['title'] ?? $className),
        'icon' => (string) ($item['icon'] ?? 'fas fa-bolt'),
        'description' => (string) ($item['description'] ?? ''),
        'arguments' => $arguments,
        'allowExtraArguments' => (bool) ($item['allowExtraArguments'] ?? false),
        'summary' => (string) ($item['summary'] ?? ''),
      ];
    }

    return [ 'status' => 'success', 'actions' => $actions ];
  }

}
