<?php

namespace Hubleto\App\Community\EmailMarketing\Integrations;

use Hubleto\App\Community\EmailMarketing\Workflow as AppWorkflow;

/**
 * Workflows of the EmailMarketing app (Workflow app). Initialized by the Workflow app when it needs it.
 */
class Workflow extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers workflow groups of the app in the workflow manager.
   *
   * @param \Hubleto\Erp\App $app The EmailMarketing app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Workflow\Services\Integrations */
    $workflowIntegrations = $this->getService(\Hubleto\App\Community\Workflow\Services\Integrations::class);
    $workflowIntegrations->addWorkflowGroup($this->app, 'email-marketing', AppWorkflow::class);
  }

}
