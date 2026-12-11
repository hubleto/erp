<?php

namespace Hubleto\App\Community\Tools\Services;

use Hubleto\Framework\Interfaces\AppInterface;

/**
 * Registry of tools shown in the Tools app.
 *
 * Apps register their tools in the class Integrations\Tools of the app (AppName/Integrations/Tools.php),
 * whose init() is called only when the Tools app needs it (AppManager::initIntegrations()), e.g.:
 *
 *   $toolsIntegrations = $this->getService(\Hubleto\App\Community\Tools\Services\Integrations::class);
 *   $toolsIntegrations->addTool($this->app, [ 'title' => ..., 'icon' => ..., 'url' => ... ]);
 */
class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  /** Tools registered by addTool(). */
  protected array $tools = [];

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void
  {
  }

  /**
   * Loads integrations of all enabled apps with the Tools app (their Integrations\Tools classes).
   * Called by getters before they read registered items.
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void
  {
    $this->appManager()->initIntegrations('Tools');
  }

  /**
   * Registers a tool shown in the Tools app.
   *
   * The tool is an array:
   *   - title: translated title of the tool
   *   - icon: Font Awesome icon, e.g. 'fas fa-screwdriver-wrench'
   *   - url: URL of the tool, relative to the project URL
   *
   * @param AppInterface $app App providing the tool.
   * @param array $tool Definition of the tool.
   *
   * @return void
   */
  public function addTool(AppInterface $app, array $tool): void
  {
    $this->tools[] = $tool;
  }

  /**
   * Returns tools registered by addTool().
   *
   * @return array
   */
  public function getTools(): array
  {
    $this->lazyLoadIntegrations();
    return $this->tools;
  }

}
