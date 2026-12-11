<?php

namespace Hubleto\App\Community\Leads\Integrations;

use Hubleto\App\Community\Leads\Workflow as AppWorkflow;

/**
 * Workflows of the Leads app (Workflow app). Initialized by the Workflow app when it needs it.
 */
class Workflow extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers workflow groups of the app in the workflow manager.
   *
   * @param \Hubleto\Erp\App $app The Leads app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Workflow\Services\Integrations */
    $workflowIntegrations = $this->getService(\Hubleto\App\Community\Workflow\Services\Integrations::class);
    $workflowIntegrations->addWorkflowGroup($this->app, 'leads', AppWorkflow::class);
  }

}
