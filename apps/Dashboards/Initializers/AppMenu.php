<?php

namespace Hubleto\App\Community\Dashboards\Initializers;

/**
 * Items of the app menu (Desktop app) of the Dashboards app. Registered by Loader::init().
 */
class AppMenu extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Dashboards app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'dashboards', $this->app->translate('Dashboards'), 'fas fa-table');
    $appMenu->addItem($this->app, 'dashboards/manage', $this->app->translate('Manage'), 'fas fa-list');
  }

}
