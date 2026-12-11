<?php

namespace Hubleto\App\Community\Projects\Integrations;

/**
 * Integration of the Projects app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Projects app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'projects', $this->app->translate('Projects'), 'fas fa-diagram-project');
    $desktopIntegrations->addAppMenuItem($this->app, 'projects/milestones', $this->app->translate('Milestones'), 'fas fa-calendar-check');
    $desktopIntegrations->addAppMenuItem($this->app, 'projects/tasks', $this->app->translate('Assign task to project'), 'fas fa-check-double');
    $desktopIntegrations->addAppMenuItem($this->app, 'projects/orders', $this->app->translate('Assign project to order'), 'fas fa-check-double');
    $desktopIntegrations->addAppMenuItem($this->app, 'projects/milestone', $this->app->translate('Assign task to milestone'), 'fas fa-check-double');
    $desktopIntegrations->addAppMenuItem($this->app, 'projects/monthly-summary', $this->app->translate('Monthly summary'), 'fas fa-chart-bar');
    $desktopIntegrations->addAppMenuItem($this->app, 'projects/calendar?show=projects', $this->app->translate('Calendar'), 'fas fa-calendar');
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('projects/milestones', 'fas fa-calendar-check', 'Milestones') . '
        ' . $this->app->secondSidebarButton('projects/tasks', 'fas fa-check-double', 'Assign task to project') . '
        ' . $this->app->secondSidebarButton('projects/tasks/milestones', 'fas fa-check-double', 'Assign task to milestone') . '
        ' . $this->app->secondSidebarButton('projects/orders', 'fas fa-check-double', 'Assign project to order') . '
        ' . $this->app->secondSidebarButton('projects/monthly-summary', 'fas fa-chart-bar', 'Monthly summary') . '
        ' . $this->app->secondSidebarButton('projects/rates', 'fas fa-euro-sign', 'Rates') . '
        ' . $this->app->secondSidebarButton('calendar?show=projects', 'fas fa-calendar-days', 'Calendar') . '
      </div>
    ';
  }

}
