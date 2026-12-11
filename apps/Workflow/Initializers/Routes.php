<?php

namespace Hubleto\App\Community\Workflow\Initializers;

use Hubleto\App\Community\Workflow\Controllers;

/**
 * Routes of the Workflow app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Workflow app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('workflow/workflows', Controllers\Workflows::class);
    $this->router()->crud('workflow/steps', Controllers\WorkflowSteps::class);

    $this->router()->get([
      '/^workflow\/api\/get-workflows\/?$/' => Controllers\Api\GetWorkflows::class,
      '/^workflow\/api\/get-workflow-step-by-tag\/?$/' => Controllers\Api\GetWorkflowStepByTag::class,

      '/^workflow\/boards\/items-with-not-updated-step\/?$/' => Controllers\Boards\ItemsWithNotUpdatedStep::class,

      '/^workflow\/?$/' => Controllers\Home::class,
      '/^workflow\/(?<idWorkflow>\d+)\/?$/' => Controllers\Workflow::class,
    ]);
  }

}
