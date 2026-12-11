<?php

namespace Hubleto\App\Community\Customers\Integrations;

/**
 * Settings of the Customers app, shown in the Settings app. Initialized by the Settings app when it needs it.
 */
class Settings extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers settings of the app in the Settings app.
   *
   * @param \Hubleto\Erp\App $app The Customers app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Settings\Services\Integrations $settingsIntegrations */
    $settingsIntegrations = $this->getService(\Hubleto\App\Community\Settings\Services\Integrations::class);
    $settingsIntegrations->addSetting($this->app, [
      'title' => $this->app->translate('Customer Tags'),
      'icon' => 'fas fa-tags',
      'url' => 'customers/tags',
    ]);
  }

}
