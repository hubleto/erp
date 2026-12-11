<?php

namespace Hubleto\App\Community\Cashdesk\Initializers;

/**
 * Items of the app menu (Desktop app) of the Cashdesk app. Registered by Loader::init().
 */
class AppMenu extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Cashdesk app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'cashdesk', $this->app->translate('Cashdesk'), 'fas fa-cash-register');
    $appMenu->addItem($this->app, 'cashdesk/cash-registers', $this->app->translate('Cash registers'), 'fas fa-cash-register');
    $appMenu->addItem($this->app, 'cashdesk/receipts', $this->app->translate('Receipts'), 'fas fa-receipt');
  }

}
