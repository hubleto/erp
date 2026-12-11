<?php

namespace Hubleto\App\Community\HrRecruitment\Initializers;

use Hubleto\App\Community\HrRecruitment\Workflow;

/**
 * Workflows of the HrRecruitment app (Workflow app). Registered by Loader::init().
 */
class Workflows extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers workflow groups of the app in the workflow manager.
   *
   * @param \Hubleto\Erp\App $app The HrRecruitment app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $workflowManager = $this->getService(\Hubleto\App\Community\Workflow\Services\Manager::class);
    $workflowManager->addWorkflowGroup($this->app, 'hr_recruitment', Workflow::class);
  }

}
