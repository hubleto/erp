<?php

namespace Hubleto\App\Community\HrAttendance\Integrations;

use Hubleto\App\Community\HrAttendance\Workflow as AppWorkflow;

/**
 * Workflows of the HrAttendance app (Workflow app). Initialized by the Workflow app when it needs it.
 */
class Workflow extends \Hubleto\Erp\Core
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

    $workflowIntegrations = $this->getService(\Hubleto\App\Community\Workflow\Services\Integrations::class);
    $workflowIntegrations->addWorkflowGroup($this->app, 'hr_attendance', AppWorkflow::class);
  }

}
