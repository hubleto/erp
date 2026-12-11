<?php

namespace Hubleto\App\Community\EmailMarketing\Initializers;

/**
 * Items of the app menu (Desktop app) of the EmailMarketing app. Registered by Loader::init().
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The EmailMarketing app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\AppMenuManager */
    $appMenu = $this->getService(\Hubleto\App\Community\Desktop\Services\AppMenuManager::class);
    $appMenu->addItem($this->app, 'email-marketing/emails', $this->app->translate('Emails'), 'fas fa-users-viewfinder');
    $appMenu->addItem($this->app, 'email-marketing/email-recipients', $this->app->translate('Recipients'), 'fas fa-paper-plane');
    $appMenu->addItem($this->app, 'email-marketing/recipient-statuses', $this->app->translate('Recipient statuses'), 'fas fa-check-double');
  }

}
