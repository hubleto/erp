<?php

namespace Hubleto\App\Community\Notifications\Extendibles;

use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;
use Hubleto\App\Community\Deals\Models\Deal;
use Hubleto\App\Community\Notifications\Automats\Actions\CreateNotification;
use Hubleto\App\Community\Tasks\Models\Task;

/**
 * Examples of automats using notifications. See Automat app, Extendibles/AutomatExamples.php.
 */
class AutomatExamples extends \Hubleto\Framework\Extendible
{
  public function getItems(): array
  {
    return [
      [
        'name' => $this->app->translate('Notify managers about won deals'),
        'title' => $this->app->translate('Notify the manager of a deal when it is won'),
        'description' => $this->app->translate(
          'When a deal is moved to the "WON" step, it is marked as closed and its manager gets a notification with a link to the deal. '
          . 'Administrators are notified by email. Closing the deal makes sure the notification is sent only once. '
          . 'Nobody is notified about their own changes, so the manager is not notified when they move the deal themselves.'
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
            'action' => CreateNotification::class,
            'arguments' => [
              'recipientField' => 'id_manager',
              'idRecipient' => '',
              'subject' => $this->app->translate('A deal was won'),
              'body' => $this->app->translate('Your team has won a deal. Check it and plan the next steps.'),
            ],
          ],
          [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A deal was won') ] ],
        ],
      ],
      [
        'name' => $this->app->translate('Notify developers about failed tests'),
        'title' => $this->app->translate('Notify the developer of a task when it fails testing'),
        'description' => $this->app->translate(
          'Every time a task in the "Test failed" step is saved (e.g. right after the tester moved it there), '
          . 'its developer gets a notification with a link to the task and administrators are notified by email.'
        ),
        'trigger' => 'onModelAfterUpdate',
        'model' => Task::class,
        'conditions' => [
          [ 'evaluator' => WorkflowCompare::class, 'arguments' => [ 'tagIs' => 'task-test-failed' ] ],
        ],
        'actions' => [
          [
            'action' => CreateNotification::class,
            'arguments' => [
              'recipientField' => 'id_developer',
              'idRecipient' => '',
              'subject' => $this->app->translate('Your task failed testing'),
              'body' => $this->app->translate('Please fix the task and move it to "Ready to test" again.'),
            ],
          ],
          [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A task failed testing') ] ],
        ],
      ],
    ];
  }
}
