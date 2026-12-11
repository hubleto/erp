<?php

namespace Hubleto\App\Community\Contacts\Integrations;

/**
 * Settings of the Contacts app, shown in the Settings app. Initialized by the Settings app when it needs it.
 */
class Settings extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers settings of the app in the Settings app.
   *
   * @param \Hubleto\Erp\App $app The Contacts app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Settings\Loader $settingsApp */
    $settingsApp = $this->appManager()->getApp(\Hubleto\App\Community\Settings\Loader::class);
    // $settingsApp->addSetting($this->app, ['title' => $this->app->translate('Contact Categories'), 'icon' => 'fas fa-phone', 'url' => 'contacts/categories']);
    $settingsApp->addSetting($this->app, [
      'title' => $this->app->translate('Contact Tags'),
      'icon' => 'fas fa-tags',
      'url' => 'contacts/tags',
    ]);
  }

}
