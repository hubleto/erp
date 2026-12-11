<?php

namespace Hubleto\App\Community\Api\Integrations;

/**
 * Items of the app menu (Desktop app) of the Api app. Registered by Loader::init().
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Api app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'api', $this->app->translate('API'), 'fas fa-arrow-right-arrow-left');
    $appMenu->addItem($this->app, 'api/keys', $this->app->translate('Keys'), 'fas fa-key');
    $appMenu->addItem($this->app, 'api/usage', $this->app->translate('Usage log'), 'fas fa-check-double');
  }

}
