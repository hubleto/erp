<?php

namespace Hubleto\App\Community\EmailMarketing\Initializers;

use Hubleto\App\Community\EmailMarketing\Workflow;

/**
 * Workflows of the EmailMarketing app (Workflow app). Registered by Loader::init().
 */
class Workflows extends \Hubleto\Erp\Core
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

    /** @var \Hubleto\App\Community\Workflow\Services\Manager */
    $workflowManager = $this->getService(\Hubleto\App\Community\Workflow\Services\Manager::class);
    $workflowManager->addWorkflowGroup($this->app, 'email-marketing', Workflow::class);
  }

}
