<?php

namespace Hubleto\App\Community\Settings\Integrations;

/**
 * Integration of the Settings app with the Desktop app: the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Settings app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    $hasCloudApp = $this->appManager()->isAppInstalled('Hubleto\\App\\Enterprise\\Cloud');

    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('settings/about-me', 'fas fa-circle-user', 'My profile') . '
        ' . $this->app->secondSidebarButton('settings/update-password', 'fas fa-shield', 'Change password') . '
        <br/>
        ' . $this->app->secondSidebarButton('settings/users', 'fas fa-user', 'Users') . '
        ' . $this->app->secondSidebarButton('settings/access-to-apps', 'fas fa-table-cells', 'Access to apps') . '
        ' . $this->app->secondSidebarButton('settings/companies', 'fas fa-warehouse', 'Companies') . '
        ' . $this->app->secondSidebarButton('settings/apps', 'fas fa-puzzle-piece', 'Apps') . '
        ' . ($hasCloudApp ? $this->app->secondSidebarButton('cloud', 'fas fa-cloud', 'Account') : '') . '
        ' . $this->app->secondSidebarButton('settings/localization', 'fas fa-earth-europe', 'Localization') . '
        ' . $this->app->secondSidebarButton('settings/theme', 'fas fa-palette', 'Theme') . '
        <br/>
        ' . $this->app->secondSidebarButton('settings/teams', 'fas fa-users', 'Teams') . '
        ' . $this->app->secondSidebarButton('settings/sidebar', 'fas fa-bars', 'Sidebar') . '
      </div>
    ';
  }

}
