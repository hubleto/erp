<?php

namespace Hubleto\App\Community\Leads\Initializers;

/**
 * Settings of the Leads app, shown in the Settings app. Registered by Loader::init().
 */
class Settings extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers settings of the app in the Settings app.
   *
   * @param \Hubleto\Erp\App $app The Leads app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $settingsApp = $this->appManager()->getApp(\Hubleto\App\Community\Settings\Loader::class);
    $settingsApp->addSetting($this->app, [
      'title' => $this->app->translate('Lead Tags'),
      'icon' => 'fas fa-tags',
      'url' => 'leads/tags',
    ]);
    // $settingsApp->addSetting($this->app, [
    //   'title' => $this->app->translate('Lead Lost Reasons'),
    //   'icon' => 'fas fa-tags',
    //   'url' => 'leads/lost-reasons',
    // ]);
  }

}
