<?php

namespace Hubleto\App\Community\Dashboards\Services;

class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  protected array $boards = [];

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void
  {
  }

  /**
   * Loads integrations of all enabled apps with the Dashboards app (their Integrations\Dashboards classes).
   * Called by getters before they read registered items.
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void
  {
    $this->appManager()->initIntegrations('Dashboards');
  }

  public function getBoards(): array
  {
    $this->lazyLoadIntegrations();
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