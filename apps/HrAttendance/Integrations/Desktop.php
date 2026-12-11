<?php

namespace Hubleto\App\Community\HrAttendance\Integrations;

/**
 * Integration of the HrAttendance app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The HrAttendance app.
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
      ['url' => 'hr-attendance', 'title' => $this->app->translate('Attendance'), 'icon' => 'fas fa-clock'],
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
