<?php

namespace Hubleto\App\Community\HrLeave\Integrations;

/**
 * Integration of the HrLeave app with the Desktop app: the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The HrLeave app.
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
    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->app->secondSidebarButton('hr-leave/requests', 'fas fa-file-circle-check', 'Leave requests') . '
        ' . $this->app->secondSidebarButton('hr-leave/types', 'fas fa-list-check', 'Leave types') . '
        ' . $this->app->secondSidebarButton('hr-leave/balances', 'fas fa-scale-balanced', 'Entitlements') . '
        ' . $this->app->secondSidebarButton('calendar?show=hr-leave', 'fas fa-calendar-days', 'Leave calendar') . '
      </div>
    ';
  }

  // Uncomment following to show the badge number of the app in the sidebar.
  // public function getSidebarBadgeNumber(): int
  // {
  //   $counter = $this->getService(\Hubleto\App\Community\HrLeave\Services\Counter::class);
  //   return $counter->pendingRequests();
  // }

}
