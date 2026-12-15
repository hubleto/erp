<?php

namespace Hubleto\App\Community\Workflow\Integrations;

use Hubleto\App\Community\Workflow\Automats\Actions\SetWorkflow;

/**
 * Triggers, actions and examples of automats (Automat app) provided by the Workflow app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers, actions and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The Workflow app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Automat\Services\Integrations */
    $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);

    $automatIntegrations->addAction($this->app, [
      'action' => SetWorkflow::class,
      'title' => $this->app->translate('Move record to a workflow step'),
      'icon' => 'fas fa-forward-step',
      'description' => $this->app->translate(
        'Moves the saved record to the step with the given tag. '
        . 'The step is looked up in the workflow the record already uses; if there is no such step, the action fails '
        . 'and the following actions are skipped.'
      ),
      'arguments' => [
        [
          'name' => 'tag',
          'title' => $this->app->translate('Step tag'),
          'placeholder' => $this->app->translate('e.g. order-paid'),
        ],
      ],
      'summary' => $this->app->translate('move record to workflow step "{tag}"'),
      'editorComponent' => 'WorkflowSetWorkflowActionEditor', // registered in Loader.tsx
    ]);
  }

}
