<?php

namespace Hubleto\App\Community\Orders\Integrations;

/**
 * Items of the app menu (Desktop app) of the Orders app. Registered by Loader::init().
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Orders app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'orders', $this->app->translate('Orders'), 'fas fa-money-check-dollar');
    $appMenu->addItem($this->app, 'orders/items', $this->app->translate('Items'), 'fas fa-list');
    $appMenu->addItem($this->app, 'orders/quotes', $this->app->translate('Quotes'), 'fas fa-receipt');
  }

}
