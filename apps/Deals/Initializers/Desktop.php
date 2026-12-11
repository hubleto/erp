<?php

namespace Hubleto\App\Community\Deals\Initializers;

/**
 * Items of the app menu (Desktop app) of the Deals app. Registered by Loader::init().
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Deals app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'deals', $this->app->translate('Deals'), 'fas fa-people-arrows');
    $appMenu->addItem($this->app, 'deals/plan', $this->app->translate('Plan'), 'fas fa-list-ol');
    $appMenu->addItem($this->app, 'calendar?show=deals', $this->app->translate('Calendar'), 'fas fa-calendar-days');
  }

}
