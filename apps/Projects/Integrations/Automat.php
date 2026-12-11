<?php

namespace Hubleto\App\Community\Projects\Integrations;

use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Workflow\Automats\Actions\SetWorkflow;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;
use Hubleto\App\Community\Projects\Models\Project;

/**
 * Triggers, actions and examples of automats (Automat app) provided by the Projects app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers, actions and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The Projects app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Automat\Services\Integrations */
    $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);

    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Close delivered projects'),
      'title' => $this->app->translate('Close a project when it is delivered'),
      'description' => $this->app->translate(
        'When a project is moved to the "Delivered" step, it is automatically marked as closed and administrators are notified by email.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Project::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'project-delivered' ] ],
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '!=', 'value' => '1' ] ],
      ],
      'actions' => [
        [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => '1' ] ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A project was delivered') ] ],
      ],
    ]);
    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Move closed projects to Delivered'),
      'title' => $this->app->translate('Move a closed project to the "Delivered" step'),
      'description' => $this->app->translate(
        'When somebody closes a project which is not delivered yet, the project is moved to the "Delivered" step '
        . 'and administrators are notified by email.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Project::class,
      'conditions' => [
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '=', 'value' => '1' ] ],
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIsNot' => 'project-delivered' ] ],
      ],
      'actions' => [
        [ 'action' => SetWorkflow::class, 'arguments' => [ 'tag' => 'project-delivered' ] ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A closed project was moved to Delivered') ] ],
      ],
    ]);
  }

}
