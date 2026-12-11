<?php

namespace Hubleto\App\Community\Desktop\Initializers;

use Hubleto\App\Community\Desktop\Services\Sidebar;
use Hubleto\App\Community\Desktop\Controllers;

/**
 * Routes of the Desktop app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Desktop app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^$/' => Controllers\Home::class,
      '/^desktop\/api\/set-sidebar-group-collapsed\/?$/' => Controllers\Api\SetSidebarGroupCollapsed::class,
      '/^desktop\/api\/update-sidebar-badge-numbers\/?$/' => Controllers\Api\UpdateSidebarBadgeNumbers::class,
    ]);

    /** @var Sidebar */
    $sidebarService = $this->getService(Sidebar::class);

    $sidebarGroups = $sidebarService->getSidebarGroups();
    foreach ($sidebarGroups as $key => $group) {
      $this->router()->get([
        '/^~\/' . $key . '$/' => ['controller' => $group['controller'] ?? Controllers\SidebarGroup::class, 'vars' => ['group' => $key]],
      ]);
    }
  }

}
