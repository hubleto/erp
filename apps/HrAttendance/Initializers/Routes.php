<?php

namespace Hubleto\App\Community\HrAttendance\Initializers;

use Hubleto\App\Community\HrAttendance\Controllers;

/**
 * Routes of the HrAttendance app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The HrAttendance app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('hr-attendance', Controllers\Attendances::class);
    $this->router()->crud('hr-attendance/shifts', Controllers\Shifts::class);
  }

}
