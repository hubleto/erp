<?php

namespace Hubleto\App\Community\Automat\Integrations;

use Hubleto\App\Community\Automat\Automats\Triggers\OnModelAfterUpdate;
use Hubleto\App\Community\Automat\Automats\Actions\LogMessage;
use Hubleto\App\Community\Automat\Automats\Actions\SendEmail;
use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;
use Hubleto\App\Community\Automat\Services;

/**
 * Triggers, actions and examples of automats (Automat app) provided by the Automat app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers, actions and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The Automat app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var Services\Integrations */
    $automatIntegrations = $this->getService(Services\Integrations::class);

    $automatIntegrations->addTrigger($this->app, [
      'trigger' => OnModelAfterUpdate::TRIGGER,
      'listener' => OnModelAfterUpdate::class,
      'title' => $this->app->translate('A record is saved'),
      'icon' => 'fas fa-floppy-disk',
      'description' => $this->app->translate(
        'An existing record (deal, order, task, ...) is saved. Creating or deleting a record does not start automats. '
        . 'Select a record model to limit the automat to records of one model.'
      ),
      'summary' => $this->app->translate('an existing record is saved'),
      'recordModelSelectable' => true,
      'arguments' => [
        [ 'name' => 'updatedRecord', 'description' => $this->app->translate('The saved record.') ],
      ],
      'noConditionsText' => $this->app->translate('No conditions yet. Without conditions, the actions run every time a record of the selected record model (or of any model, if none is selected) is saved.'),
    ]);

    $automatIntegrations->addAction($this->app, [
      'action' => UpdateRecord::class,
      'title' => $this->app->translate('Set a field of the saved record'),
      'icon' => 'fas fa-pen',
      'description' => $this->app->translate('Writes a value into a field (database column) of the saved record, e.g. set is_closed to 1.'),
      'arguments' => [
        [
          'name' => 'column',
          'title' => $this->app->translate('Field'),
          'type' => 'field',
          'fieldScope' => 'own',
          'placeholder' => $this->app->translate('e.g. is_closed'),
        ],
        [
          'name' => 'value',
          'title' => $this->app->translate('New value'),
          'type' => 'fieldValue',
          'fieldArgument' => 'column',
          'placeholder' => $this->app->translate('e.g. 1'),
          'hint' => $this->app->translate('The input depends on the type of the selected field. Leave empty to clear the field.'),
          'emptyText' => $this->app->translate('(empty)'),
        ],
      ],
      'summary' => $this->app->translate('set field "{column}" to "{value}"'),
    ]);
    $automatIntegrations->addAction($this->app, [
      'action' => LogMessage::class,
      'title' => $this->app->translate('Write a message to the log'),
      'icon' => 'fas fa-file-lines',
      'description' => $this->app->translate('Writes a message to the application log. Handy for testing that an automat fires before adding real actions.'),
      'arguments' => [
        [
          'name' => 'message',
          'title' => $this->app->translate('Message'),
          'placeholder' => $this->app->translate('e.g. Big deal was updated'),
        ],
      ],
      'summary' => $this->app->translate('write to log: "{message}"'),
    ]);
    $automatIntegrations->addAction($this->app, [
      'action' => SendEmailToAdministrator::class,
      'title' => $this->app->translate('Send email to administrator'),
      'icon' => 'fas fa-envelope',
      'description' => $this->app->translate(
        'Sends a notification email to all active users of type Administrator. '
        . 'The email contains the message entered below and the data provided by the trigger in simple tables '
        . '(the saved record, or the signed-in user and sign-in details). Requires SMTP to be configured.'
      ),
      'arguments' => [
        [
          'name' => 'subject',
          'title' => $this->app->translate('Subject'),
          'placeholder' => $this->app->translate('e.g. A user signed in'),
          'hint' => $this->app->translate('Optional. Default is "Automat notification".'),
          'emptyText' => $this->app->translate('Automat notification'),
        ],
        [
          'name' => 'message',
          'title' => $this->app->translate('Message in body'),
          'placeholder' => $this->app->translate('e.g. Please check this record.'),
          'hint' => $this->app->translate('Optional. Shown at the beginning of the email, above the data provided by the trigger.'),
        ],
      ],
      'summary' => $this->app->translate('send email to administrator: "{subject}"'),
    ]);

    // sent using an email account of the Mail app
    if ($this->appManager()->isAppEnabled('Hubleto\App\Community\Mail')) {
      $automatIntegrations->addAction($this->app, [
        'action' => SendEmail::class,
        'title' => $this->app->translate('Send email to a user'),
        'icon' => 'fas fa-paper-plane',
        'description' => $this->app->translate(
          'Sends an email to the selected user from the selected email account of the Mail app, using the SMTP of the account. '
          . 'The email contains the message entered below and the data provided by the trigger in simple tables. '
          . 'A copy of the email is stored in the Mail app.'
        ),
        'arguments' => [
          [
            'name' => 'senderAccount',
            'title' => $this->app->translate('Sender account'),
            'type' => 'lookup',
            'lookupModel' => \Hubleto\App\Community\Mail\Models\Account::class,
            'hint' => $this->app->translate('Email account (Mail app) the email is sent from. Its SMTP settings are used.'),
          ],
          [
            'name' => 'to',
            'title' => $this->app->translate('To'),
            'type' => 'userSelect',
            'hint' => $this->app->translate('User who receives the email.'),
          ],
          [
            'name' => 'cc',
            'title' => $this->app->translate('CC'),
            'type' => 'userSelect',
            'hint' => $this->app->translate('Optional. User who receives a copy of the email.'),
            'emptyText' => $this->app->translate('(nobody)'),
          ],
          [
            'name' => 'bcc',
            'title' => $this->app->translate('BCC'),
            'type' => 'userSelect',
            'hint' => $this->app->translate('Optional. User who receives a hidden copy of the email.'),
            'emptyText' => $this->app->translate('(nobody)'),
          ],
          [
            'name' => 'subject',
            'title' => $this->app->translate('Subject'),
            'placeholder' => $this->app->translate('e.g. A deal was won'),
            'hint' => $this->app->translate('Optional. Default is "Automat notification".'),
            'emptyText' => $this->app->translate('Automat notification'),
          ],
          [
            'name' => 'message',
            'title' => $this->app->translate('Message in body'),
            'placeholder' => $this->app->translate('e.g. Please check this record.'),
            'hint' => $this->app->translate('Optional. Shown at the beginning of the email, above the data provided by the trigger.'),
          ],
        ],
        'summary' => $this->app->translate('send email to {to}: "{subject}"'),
      ]);
    }

    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Log saved records'),
      'title' => $this->app->translate('Write a message to the log when any record is saved'),
      'description' => $this->app->translate(
        'Every time an existing record of any model is saved, a message is written to the application log. '
        . 'Use it to check that automats run, then select a record model and replace the action with a real one.'
      ),
      'trigger' => OnModelAfterUpdate::TRIGGER,
      'model' => '',
      'conditions' => [],
      'actions' => [
        [ 'action' => LogMessage::class, 'arguments' => [ 'message' => $this->app->translate('A record was saved.') ] ],
      ],
    ]);
  }

}
