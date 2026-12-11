<?php

namespace Hubleto\App\Community\Projects\Integrations;

/**
 * Integration of the Projects app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Projects app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;
  }

  /**
   * Returns items of the app menu. Called by the Desktop app only when the app is activated.
   *
   * @return array<int, array{url: string, title: string, icon: string}>
   */
  public function getAppMenuItems(): array
  {
    return [
      ['url' => 'projects', 'title' => $this->app->translate('Projects'), 'icon' => 'fas fa-diagram-project'],
      ['url' => 'projects/milestones', 'title' => $this->app->translate('Milestones'), 'icon' => 'fas fa-calendar-check'],
      ['url' => 'projects/tasks', 'title' => $this->app->translate('Assign task to project'), 'icon' => 'fas fa-check-double'],
      ['url' => 'projects/orders', 'title' => $this->app->translate('Assign project to order'), 'icon' => 'fas fa-check-double'],
      ['url' => 'projects/milestone', 'title' => $this->app->translate('Assign task to milestone'), 'icon' => 'fas fa-check-double'],
      ['url' => 'projects/monthly-summary', 'title' => $this->app->translate('Monthly summary'), 'icon' => 'fas fa-chart-bar'],
      ['url' => 'projects/calendar?show=projects', 'title' => $this->app->translate('Calendar'), 'icon' => 'fas fa-calendar'],
    ];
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
