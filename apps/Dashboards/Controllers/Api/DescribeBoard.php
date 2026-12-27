<?php

namespace Hubleto\App\Community\Dashboards\Controllers\Api;

use Hubleto\App\Community\Dashboards\Services\Integrations;
use Hubleto\App\Community\Dashboards\Controller as DashboardController;

class DescribeBoard extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'urlSlug' => ['type' => 'string', 'required' => true, 'description' => 'URL slug of the board.'],
  ];

  public function renderJson(): array
  {
    $urlSlug = $this->router()->urlParamAsString("urlSlug");

    if (empty($urlSlug)) throw new \Exception('Empty urlSlug.');

    /** @var Integrations */
    $integrations = $this->getService(Integrations::class);
    $boards = $integrations->getBoards();

    if (!isset($boards[$urlSlug])) throw new \Exception('Board ' . $urlSlug . ' not found.');

    $board = $boards[$urlSlug];

    if (!isset($board['controllerClass']) || empty($board['controllerClass'])) throw new \Exception('Cannot load board description for ' . $urlSlug . '.');

    $controllerClass = $board['controllerClass'] ?? '';
    if (!class_exists($controllerClass)) throw new \Exception('Invalid description loader for ' . $urlSlug . '.');

    /** @var DashboardController */
    $controller = $this->getService($controllerClass);

    if (method_exists($controller, 'getConfigurationOptionsDescription')) {
      $options = $controller->getConfigurationOptionsDescription();
    } else {
      throw new \Exception('Unable to load description for ' . $urlSlug . '.');
    }

    return [
      'options' => $options,
    ];
  }
}
