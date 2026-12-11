<?php

namespace Hubleto\App\Community\HrAttendance\Initializers;

use Hubleto\App\Community\HrAttendance\Workflow;

/**
 * Workflows of the HrAttendance app (Workflow app). Registered by Loader::init().
 */
class Workflows extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers workflow groups of the app in the workflow manager.
   *
   * @param \Hubleto\Erp\App $app The HrAttendance app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $workflowManager = $this->getService(\Hubleto\App\Community\Workflow\Services\Manager::class);
    $workflowManager->addWorkflowGroup($this->app, 'hr_attendance', Workflow::class);
  }

}
