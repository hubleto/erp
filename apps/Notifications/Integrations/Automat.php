<?php

namespace Hubleto\App\Community\Notifications\Integrations;

use Hubleto\App\Community\Notifications\Automats\Actions\CreateNotification;
use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\Community\Automat\Automats\Evaluators\WorkflowCompare;
use Hubleto\App\Community\Deals\Models\Deal;
use Hubleto\App\Community\Notifications\Automats\Triggers\OnNotificationCreated;
use Hubleto\App\Community\Notifications\Models\Notification;
use Hubleto\App\Community\Tasks\Models\Task;

/**
 * Triggers, actions and examples of automats (Automat app) provided by the Notifications app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers, actions and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The Notifications app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Automat\Services\Integrations */
    $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);


    $automatIntegrations->addTrigger($this->app, [
      'trigger' => OnNotificationCreated::TRIGGER,
      'listener' => OnNotificationCreated::class,
      'title' => $this->app->translate('A notification is created'),
      'icon' => 'fas fa-paper-plane',
      'description' => $this->app->translate('A notification is created either manually or via API.'),
      'summary' => $this->app->translate('a notification is created'),
      'model' => Notification::class,
      'arguments' => [
        [ 'name' => 'updatedRecord', 'description' => $this->app->translate('The campaign.') ],
      ],
      'noConditionsText' => $this->app->translate('No conditions yet. Without conditions, the actions run every time a notification is created.'),
    ]);

    $automatIntegrations->addAction($this->app, [
      'action' => CreateNotification::class,
      'title' => $this->app->translate('Create a notification'),
      'icon' => 'fas fa-bell',
      'description' => $this->app->translate(
        'Creates a notification in the Notifications app for a user, with a link to the saved record. '
        . 'The notification is sent from the user who saved the record, so nobody is notified about their own changes.'
      ),
      'arguments' => [
        [
          'name' => 'recipientField',
          'title' => $this->app->translate('User field'),
          'type' => 'field',
          'fieldScope' => 'own',
          'defaultValue' => 'id_owner',
          'placeholder' => $this->app->translate('e.g. id_owner, id_manager'),
          'hint' => $this->app->translate('Field of the saved record with the user to notify.'),
          'emptyText' => $this->app->translate('(none)'),
        ],
        [
          'name' => 'idRecipient',
          'title' => $this->app->translate('User ID'),
          'type' => 'userSelect',
          'hint' => $this->app->translate('Optional. Notify this user too (or instead, if "User field" is empty).'),
          'emptyText' => $this->app->translate('(none)'),
        ],
        [
          'name' => 'subject',
          'title' => $this->app->translate('Subject'),
          'placeholder' => $this->app->translate('e.g. Deal was won'),
          'hint' => $this->app->translate('Optional. Default is "Automat notification".'),
          'emptyText' => $this->app->translate('Automat notification'),
        ],
        [
          'name' => 'body',
          'title' => $this->app->translate('Text'),
          'placeholder' => $this->app->translate('e.g. Please prepare the contract.'),
          'hint' => $this->app->translate('Optional. Default is the name of the automat.'),
        ],
      ],
      'summary' => $this->app->translate('notify the user in field "{recipientField}" and user {idRecipient}: "{subject}"'),
    ]);

    $automatIntegrations->addExample($this->app, [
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
    ]);
    $automatIntegrations->addExample($this->app, [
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
    ]);
  }

}
