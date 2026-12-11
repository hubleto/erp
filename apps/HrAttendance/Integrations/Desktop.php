<?php

namespace Hubleto\App\Community\HrAttendance\Integrations;

/**
 * Integration of the HrAttendance app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The HrAttendance app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $menu = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    if ($menu) {
      $menu->addItem($this->app, 'hr-attendance', $this->app->translate('Attendance'), 'fas fa-clock');
    }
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
        ' . $this->app->secondSidebarButton('hr-attendance/shifts', 'fas fa-calendar-day', 'Shift schedule') . '
      </div>
    ';
  }

  // Uncomment following to show the badge number of the app in the sidebar.
  // public function getSidebarBadgeNumber(): int
  // {
  //   $counter = $this->getService(\Hubleto\App\Community\HrAttendance\Services\Counter::class);
  //   return $counter->unapprovedRecords();
  // }

}
