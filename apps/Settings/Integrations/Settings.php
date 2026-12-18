<?php

namespace Hubleto\App\Community\Settings\Integrations;


/**
 * Settings of the Settings app, shown in the Settings app. Initialized by the Settings app when it needs it.
 */
class Settings extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers settings of the app in the Settings app.
   *
   * @param \Hubleto\Erp\App $app The Settings app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Settings\Services\Integrations $settingsIntegrations */
    $settingsIntegrations = $this->getService(\Hubleto\App\Community\Settings\Services\Integrations::class);

    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Users'), 'icon' => 'fas fa-user', 'url' => 'settings/users']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Roles'), 'icon' => 'fas fa-user-group', 'url' => 'settings/user-roles']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Access to apps'), 'icon' => 'fas fa-table-cells', 'url' => 'settings/access-to-apps']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Your companies'), 'icon' => 'fas fa-id-card', 'url' => 'settings/companies']);
    // $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('General settings'), 'icon' => 'fas fa-cog', 'url' => 'settings/general']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Permissions list'), 'icon' => 'fas fa-shield-halved', 'url' => 'settings/permissions']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Role permissions'), 'icon' => 'fas fa-user-shield', 'url' => 'settings/role-permissions']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Activity types'), 'icon' => 'fas fa-layer-group', 'url' => 'settings/activity-types']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Countries'), 'icon' => 'fas fa-globe', 'url' => 'settings/countries']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Currencies'), 'icon' => 'fas fa-dollar-sign', 'url' => 'settings/currencies']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Localization'), 'icon' => 'fas fa-earth-europe', 'url' => 'settings/localization']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Platform config'), 'icon' => 'fas fa-hammer', 'url' => 'settings/config']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Sidebar'), 'icon' => 'fas fa-bars', 'url' => 'settings/sidebar']);
    $settingsIntegrations->addSetting($this->app, ['title' => $this->app->translate('Teams'), 'icon' => 'fas fa-users', 'url' => 'settings/teams']);
  }

}
