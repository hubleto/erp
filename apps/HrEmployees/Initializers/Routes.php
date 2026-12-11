<?php

namespace Hubleto\App\Community\HrEmployees\Initializers;

use Hubleto\App\Community\HrEmployees\Controllers;

/**
 * Routes of the HrEmployees app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The HrEmployees app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('hr-employees', Controllers\Employees::class);
    $this->router()->crud('hr-employees/employment-types', Controllers\EmploymentTypes::class);
    $this->router()->crud('hr-employees/employment-statuses', Controllers\EmploymentStatuses::class);
    $this->router()->crud('hr-employees/work-locations', Controllers\WorkLocations::class);
  }

}
