<?php

namespace Hubleto\App\Community\Dashboards;

class Manager extends \Hubleto\Erp\Core
{

  protected array $boards = [];

  public function getBoards(): array
  {
    $this->appManager()->initIntegrations('Dashboards');
    return $this->boards;
  }

  public function addBoard(
    \Hubleto\Framework\Interfaces\AppInterface $app,
    string $title,
    string $boardUrlSlug,
    string $controllerClass = ''): void
  {
    $this->boards[$boardUrlSlug] = [
      'app' => $app,
      'title' => $title,
      'boardUrlSlug' => $boardUrlSlug,
      'controllerClass' => $controllerClass,
    ];
  }

}