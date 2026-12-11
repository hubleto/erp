<?php

namespace Hubleto\App\Community\HrRecruitment\Initializers;

use Hubleto\App\Community\HrRecruitment\Controllers;

/**
 * Routes of the HrRecruitment app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The HrRecruitment app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get(['hr-recruitment' => Controllers\Home::class]);

    $this->router()->crud('hr-recruitment/applications', Controllers\Applications::class);
    $this->router()->crud('hr-recruitment/candidates', Controllers\Candidates::class);
    $this->router()->crud('hr-recruitment/employment-types', Controllers\EmploymentTypes::class);
    $this->router()->crud('hr-recruitment/interviews', Controllers\Interviews::class);
    $this->router()->crud('hr-recruitment/job-openings', Controllers\JobOpenings::class);
    $this->router()->crud('hr-recruitment/work-locations', Controllers\WorkLocations::class);
  }

}
