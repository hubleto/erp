<?php

namespace Hubleto\App\Community\Mail\Integrations;

/**
 * Items of the app menu (Desktop app) of the Mail app. Registered by Loader::init().
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Mail app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'mail', $this->app->translate('Mail'), 'fas fa-envelope');
    $appMenu->addItem($this->app, 'mail/templates', $this->app->translate('Templates'), 'fas fa-box-archive');
    // $appMenu->addItem($this->app, 'mail/drafts', $this->app->translate('Drafts'), 'fas fa-box-archive');
    $appMenu->addItem($this->app, 'mail/accounts', $this->app->translate('Accounts'), 'fas fa-box-archive');
    $appMenu->addItem($this->app, 'mail/scheduled', $this->app->translate('Scheduled to send'), 'fas fa-clock');
    $appMenu->addItem($this->app, 'mail/sent', $this->app->translate('Sent from Hubleto'), 'fas fa-paper-plane');
  }

}
