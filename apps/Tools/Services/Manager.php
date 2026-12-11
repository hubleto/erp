<?php

namespace Hubleto\App\Community\Tools\Services;

use Hubleto\Framework\Interfaces\AppInterface;

/**
 * Registry of tools shown in the Tools app.
 *
 * Apps register their tools in the class Integrations\Tools of the app (AppName/Integrations/Tools.php),
 * whose init() is called only when the Tools app needs it (AppManager::initIntegrations()), e.g.:
 *
 *   $toolsManager = $this->getService(\Hubleto\App\Community\Tools\Services\Manager::class);
 *   $toolsManager->addTool($this->app, [ 'title' => ..., 'icon' => ..., 'url' => ... ]);
 */
class Manager extends \Hubleto\Erp\Core
{

  /** Tools registered by addTool(). */
  protected array $tools = [];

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
    $this->appManager()->initIntegrations('Tools');
    return $this->tools;
  }

}
