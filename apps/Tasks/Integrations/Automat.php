<?php

namespace Hubleto\App\Community\Tasks\Integrations;

use Hubleto\App\Community\Tasks\Automats\Actions\CreateTask;
use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;
use Hubleto\App\Community\Deals\Models\Deal;
use Hubleto\App\Community\Leads\Models\Lead;
use Hubleto\App\Community\Tasks\Models\Task;

/**
 * Triggers, actions and examples of automats (Automat app) provided by the Tasks app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers, actions and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The Tasks app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Automat\Services\Integrations */
    $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);

    $triggeringUser = $this->app->translate('the user who triggered the automat');

    $automatIntegrations->addAction($this->app, [
      'action' => CreateTask::class,
      'title' => $this->app->translate('Create a task'),
      'icon' => 'fas fa-list-check',
      'description' => $this->app->translate(
        'Creates a task in the Tasks app. Developer and tester are the user who triggered the automat '
        . '(saved the record or signed in), unless you select other users. A link to the saved record is added to the description of the task.'
      ),
      'arguments' => [
        [
          'name' => 'title',
          'title' => $this->app->translate('Title'),
          'placeholder' => $this->app->translate('e.g. Prepare the contract'),
          'hint' => $this->app->translate('Optional. Default is "Follow up: <name of the automat>".'),
          'emptyText' => $this->app->translate('Follow up: <name of the automat>'),
        ],
        [
          'name' => 'description',
          'title' => $this->app->translate('Description'),
          'placeholder' => $this->app->translate('e.g. Send the contract to the customer.'),
        ],
        [
          'name' => 'deadlineInDays',
          'title' => $this->app->translate('Deadline in days'),
          'placeholder' => '7',
          'hint' => $this->app->translate('Optional. Number of days from today. Default is 7.'),
          'emptyText' => '7',
        ],
        [
          'name' => 'idDeveloper',
          'title' => $this->app->translate('Developer'),
          'type' => 'user',
          'hint' => $this->app->translate('Optional. Default is the user who triggered the automat.'),
          'emptyText' => $triggeringUser,
        ],
        [
          'name' => 'idTester',
          'title' => $this->app->translate('Tester'),
          'type' => 'user',
          'hint' => $this->app->translate('Optional. Default is the user who triggered the automat.'),
          'emptyText' => $triggeringUser,
        ],
      ],
      'summary' => $this->app->translate('create a task "{title}" for {idDeveloper}, tested by {idTester}, deadline in {deadlineInDays} days'),
    ]);

    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Close accepted tasks'),
      'title' => $this->app->translate('Close a task when it is accepted'),
      'description' => $this->app->translate(
        'When a task is moved to the "Accepted" step, it is automatically marked as closed and administrators are notified by email.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Task::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'task-accepted' ] ],
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '!=', 'value' => '1' ] ],
      ],
      'actions' => [
        [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => '1' ] ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A task was accepted') ] ],
      ],
    ]);
    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Notify about failed tests'),
      'title' => $this->app->translate('Notify administrators when a task fails testing'),
      'description' => $this->app->translate(
        'Every time a task in the "Test failed" step is saved (e.g. right after it was moved there), administrators receive an email with the details of the task.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Task::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'task-test-failed' ] ],
      ],
      'actions' => [
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A task failed testing') ] ],
      ],
    ]);
    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Notify about milestones'),
      'title' => $this->app->translate('Notify administrators when a milestone task is closed'),
      'description' => $this->app->translate(
        'Every time a closed milestone task is saved (e.g. right after it was closed), administrators receive an email, so that they can inform the customer.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Task::class,
      'conditions' => [
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_milestone', 'operator' => '=', 'value' => '1' ] ],
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '=', 'value' => '1' ] ],
      ],
      'actions' => [
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A milestone was reached') ] ],
      ],
    ]);
    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Prepare contracts for won deals'),
      'title' => $this->app->translate('Create a task to prepare the contract when a deal is won'),
      'description' => $this->app->translate(
        'When a deal is moved to the "WON" step, it is marked as closed and a task "Prepare the contract" with a deadline in 3 days '
        . 'is created for the user who moved the deal. Administrators are notified by email. '
        . 'Closing the deal makes sure the task is created only once.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Deal::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'deal-won' ] ],
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '!=', 'value' => '1' ] ],
      ],
      'actions' => [
        [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => '1' ] ],
        [
          'action' => CreateTask::class,
          'arguments' => [
            'title' => $this->app->translate('Prepare the contract'),
            'description' => $this->app->translate('Prepare the contract for the won deal and send it to the customer.'),
            'deadlineInDays' => '3',
            'idDeveloper' => '',
            'idTester' => '',
          ],
        ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A deal was won') ] ],
      ],
    ]);
    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Onboard new customers'),
      'title' => $this->app->translate('Create an onboarding task when a lead becomes a customer'),
      'description' => $this->app->translate(
        'When a lead is moved to the "Customer" step, it is marked as closed and a task "Onboard the new customer" with a deadline in 7 days '
        . 'is created for the user who moved the lead. Administrators are notified by email. '
        . 'Closing the lead makes sure the task is created only once.'
      ),
      'trigger' => 'onModelAfterUpdate',
      'model' => Lead::class,
      'conditions' => [
        [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'lead-customer' ] ],
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'is_closed', 'operator' => '!=', 'value' => '1' ] ],
      ],
      'actions' => [
        [ 'action' => UpdateRecord::class, 'arguments' => [ 'column' => 'is_closed', 'value' => '1' ] ],
        [
          'action' => CreateTask::class,
          'arguments' => [
            'title' => $this->app->translate('Onboard the new customer'),
            'description' => $this->app->translate('Welcome the customer, set up their account and plan the first meeting.'),
            'deadlineInDays' => '7',
            'idDeveloper' => '',
            'idTester' => '',
          ],
        ],
        [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A lead became a customer') ] ],
      ],
    ]);
  }

}
