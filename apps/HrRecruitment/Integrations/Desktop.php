<?php

namespace Hubleto\App\Community\HrRecruitment\Integrations;

/**
 * Integration of the HrRecruitment app with the Desktop app: the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The HrRecruitment app.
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
        ' . $this->app->secondSidebarButton('hr-recruitment/job-openings', 'fas fa-briefcase', 'Job openings') . '
        ' . $this->app->secondSidebarButton('hr-recruitment/candidates', 'fas fa-user-tie', 'Candidates') . '
        ' . $this->app->secondSidebarButton('hr-recruitment/applications', 'fas fa-file-lines', 'Applications') . '
        ' . $this->app->secondSidebarButton('hr-recruitment/interviews', 'fas fa-comments', 'Interviews') . '
        ' . $this->app->secondSidebarButton('hr-recruitment/employment-types', 'fas fa-file-contract', 'Employment types') . '
        ' . $this->app->secondSidebarButton('hr-recruitment/work-locations', 'fas fa-location-dot', 'Work locations') . '
        ' . $this->app->secondSidebarButton('calendar?show=hr-interviews', 'fas fa-calendar-days', 'Interview calendar') . '
      </div>
    ';
  }

  // Uncomment following to show the badge number of the app in the sidebar.
  // public function getSidebarBadgeNumber(): int
  // {
  //   $counter = $this->getService(\Hubleto\App\Community\HrRecruitment\Services\Counter::class);
  //   return $counter->inProgressApplications();
  // }

}
