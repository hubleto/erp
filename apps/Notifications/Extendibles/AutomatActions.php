<?php

namespace Hubleto\App\Community\Notifications\Extendibles;

use Hubleto\App\Community\Notifications\Automats\Actions\CreateNotification;

/**
 * Actions of the Notifications app for automats (Automat app).
 * See Extendibles/AutomatActions.php of the Automat app for the format.
 */
class AutomatActions extends \Hubleto\Framework\Extendible
{

  public function getItems(): array
  {
    return [
      [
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
            'placeholder' => $this->app->translate('e.g. 1'),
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
        'summary' => $this->app->translate('notify the user in field "{recipientField}" and the user with ID {idRecipient}: "{subject}"'),
      ],
    ];
  }

}
