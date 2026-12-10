<?php

namespace Hubleto\App\Community\Tasks\Extendibles;

use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;
use Hubleto\App\Community\Tasks\Models\Task;

/**
 * Examples of automats for tasks. See Automat app, Extendibles/AutomatExamples.php.
 */
class AutomatExamples extends \Hubleto\Framework\Extendible
{
  public function getItems(): array
  {
    return [
      [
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
      ],
      [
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
      ],
      [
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
      ],
    ];
  }
}
