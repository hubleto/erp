<?php

namespace Hubleto\App\Community\Automat\Controllers\Api;

use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;
use Hubleto\App\Community\Automat\Services\Integrations;

/**
 * Returns actions which can be used in automats. Actions are registered by apps with Services\Integrations::addAction().
 *
 * Request: automats/api/get-actions
 * Response: { status: 'success', actions: [ { className, app, title, icon, description, arguments, allowExtraArguments, summary }, ... ] }
 *
 * See Services\Integrations::addAction() for the format of an action definition.
 */
class GetActions extends \Hubleto\Erp\Controllers\ApiController
{

  const ARGUMENT_TYPES = ['text', 'select', 'field', 'fieldValue', 'user', 'userSelect', 'lookup', 'workflowStepTag'];

  public function response(): array
  {
    $actions = [];

    /** @var Integrations */
    $integrations = $this->getService(Integrations::class);

    $items = $integrations->getActions();

    foreach ($items as $item) {
      if (!is_array($item)) continue;

      $className = (string) ($item['action'] ?? '');
      if (!class_exists($className) || !is_subclass_of($className, AutomatActionInterface::class)) {
        $this->logger()->warning('Automat: action "' . $className . '" does not exist or does not implement AutomatActionInterface.');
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
          'fieldArgument' => (string) ($argument['fieldArgument'] ?? ''),
          'lookupModel' => (string) ($argument['lookupModel'] ?? ''),
          'options' => is_array($argument['options'] ?? null) ? $argument['options'] : null,
          'defaultValue' => isset($argument['defaultValue']) ? (string) $argument['defaultValue'] : null,
          'emptyText' => isset($argument['emptyText']) ? (string) $argument['emptyText'] : null,
          'placeholder' => (string) ($argument['placeholder'] ?? ''),
          'hint' => (string) ($argument['hint'] ?? ''),
        ];
      }

      $actions[] = [
        'className' => $className,
        'app' => (string) ($item['app'] ?? ''),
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
