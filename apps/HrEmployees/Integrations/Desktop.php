<?php

namespace Hubleto\App\Community\HrEmployees\Integrations;

/**
 * Integration of the HrEmployees app with the Desktop app: the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The HrEmployees app.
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
        ' . $this->app->secondSidebarButton('hr-employees/employment-types', 'fas fa-file-contract', 'Employment types') . '
        ' . $this->app->secondSidebarButton('hr-employees/employment-statuses', 'fas fa-user-check', 'Employment statuses') . '
        ' . $this->app->secondSidebarButton('hr-employees/work-locations', 'fas fa-location-dot', 'Work locations') . '
      </div>
    ';
  }

  // Uncomment following to show the badge number of the app in the sidebar.
  // public function getSidebarBadgeNumber(): int
  // {
  //   /** @var \Hubleto\App\Community\HrEmployees\Services\Counter */
  //   $counter = $this->getService(\Hubleto\App\Community\HrEmployees\Services\Counter::class);
  //   return $counter->activeEmployees();
  // }

}
