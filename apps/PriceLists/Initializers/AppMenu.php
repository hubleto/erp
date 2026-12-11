<?php

namespace Hubleto\App\Community\PriceLists\Initializers;

/**
 * Items of the app menu (Desktop app) of the PriceLists app. Registered by Loader::init().
 */
class AppMenu extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The PriceLists app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'price-lists', $this->app->translate('Price lists'), 'fas fa-tags');
    $appMenu->addItem($this->app, 'price-lists/items', $this->app->translate('Prices'), 'fas fa-list');
    $appMenu->addItem($this->app, 'price-lists/vat-rates', $this->app->translate('VAT rates'), 'fas fa-receipt');
    $appMenu->addItem($this->app, 'price-lists/simulator', $this->app->translate('Price simulator'), 'fas fa-flask');
  }

}
