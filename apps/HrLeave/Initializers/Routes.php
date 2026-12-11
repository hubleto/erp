<?php

namespace Hubleto\App\Community\HrLeave\Initializers;

use Hubleto\App\Community\HrLeave\Controllers;

/**
 * Routes of the HrLeave app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The HrLeave app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('hr-leave', Controllers\Leaves::class);
    $this->router()->crud('hr-leave/leave-types', Controllers\LeaveTypes::class);
    $this->router()->crud('hr-leave/leave-requests', Controllers\LeaveRequests::class);
  }

}
