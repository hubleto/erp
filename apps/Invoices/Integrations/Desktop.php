<?php

namespace Hubleto\App\Community\Invoices\Integrations;

/**
 * Items of the app menu (Desktop app) of the Invoices app. Registered by Loader::init().
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Invoices app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'invoices', $this->app->translate('Invoices'), 'fas fa-file-invoice');
    $appMenu->addItem($this->app, 'invoices/items', $this->app->translate('items'), 'fas fa-list');
    $appMenu->addItem($this->app, 'invoices/payments', $this->app->translate('Payments'), 'fas fa-euro-sign');
    $appMenu->addItem($this->app, 'invoices/payment-methods', $this->app->translate('Payment methods'), 'fas fa-wallet');
    $appMenu->addItem($this->app, 'invoices/profiles', $this->app->translate('Profiles'), 'fas fa-address-card');
  }

}
