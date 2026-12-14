<?php

namespace Hubleto\App\Community\Cashdesk\Integrations;

use Hubleto\App\Community\Cashdesk\Workflow as AppWorkflow;

/**
 * Workflows of the Cashdesk app (Workflow app). Initialized by the Workflow app when it needs it.
 */
class Workflow extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers the workflow group of receipts in the workflow manager.
   *
   * @param \Hubleto\Erp\App $app The Cashdesk app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Workflow\Services\Integrations $workflowIntegrations */
    $workflowIntegrations = $this->getService(\Hubleto\App\Community\Workflow\Services\Integrations::class);
    $workflowIntegrations->addWorkflowGroup($this->app, 'receipts', AppWorkflow::class);
  }

}
