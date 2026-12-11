<?php

namespace Hubleto\App\Community\Worksheets\Integrations;

/**
 * Integration of the Worksheets app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Worksheets app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'worksheets', $this->app->translate('Worksheets'), 'fas fa-user-clock');
    $desktopIntegrations->addAppMenuItem($this->app, 'worksheets/activity-types', $this->app->translate('Activity types'), 'fas fa-table');
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    return '
      ' . $this->app->secondSidebarTitle() .'
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('worksheets/activity-types', 'fas fa-tag', 'Activity types') . '
      </div>
    ';
  }

}
