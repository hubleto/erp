<?php

namespace Hubleto\App\Community\Orders\Integrations;

/**
 * Settings of the Orders app, shown in the Settings app. Initialized by the Settings app when it needs it.
 */
class Settings extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers settings of the app in the Settings app.
   *
   * @param \Hubleto\Erp\App $app The Orders app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $settingsIntegrations = $this->getService(\Hubleto\App\Community\Settings\Services\Integrations::class);
    // $settingsIntegrations->addSetting($this->app, [
    //   'title' => $this->app->translate('Order states'),
    //   'icon' => 'fas fa-file-lines',
    //   'url' => 'orders/states',
    // ]);
  }

}
