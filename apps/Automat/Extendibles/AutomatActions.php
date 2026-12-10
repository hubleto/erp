<?php

namespace Hubleto\App\Community\Automat\Extendibles;

use Hubleto\App\Community\Automat\Automats\Actions\LogMessage;
use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Actions\UpdateRecord;

/**
 * Actions which can be used in automats. Any app can provide its actions in `Extendibles/AutomatActions.php`.
 * They are loaded by the `automats/api/get-actions` API and offered in the Actions tab of the automat form.
 *
 * Each action is an array:
 *   - action: class of the action, must implement \Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface.
 *   - title, icon (Font Awesome), description: shown when selecting the action and in the help.
 *   - arguments: list of arguments configured by the user. Each argument:
 *       - name, title
 *       - type: 'text' (default), 'select' (with `options` [ value => label ]), 'field' (field of the saved record,
 *         `fieldScope` 'own' excludes fields of related records), 'fieldValue' (value for the field selected in the
 *         argument named in `fieldArgument`; the input depends on the type of the field: yes/no, number, date,
 *         enum values, lookup, ...), 'user' (ID of a user, empty = the user who triggered the automat),
 *         'userSelect' (ID of a user selected with the standard user selector, empty = no user) or
 *         'workflowStepTag' (tag of a workflow step selected with the workflow selector)
 *       - defaultValue: prefilled value of a new action.
 *       - emptyText: shown in the summary when the argument is empty.
 *       - placeholder, hint
 *   - allowExtraArguments: if true, the user can add any number of own arguments (name + value).
 *   - summary: one-line description of a configured action. `{name}` is replaced with the value of the argument.
 *
 * All texts must be translated.
 */
class AutomatActions extends \Hubleto\Framework\Extendible
{

  public function getItems(): array
  {
    return [
      [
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
      ],
      [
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
      ],
      [
        'action' => SendEmailToAdministrator::class,
        'title' => $this->app->translate('Send email to administrator'),
        'icon' => 'fas fa-envelope',
        'description' => $this->app->translate(
          'Sends a notification email to all active users of type Administrator. '
          . 'The email lists the arguments entered below and the data provided by the trigger in simple tables '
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
        ],
        'allowExtraArguments' => true,
        'summary' => $this->app->translate('send email to administrator: "{subject}"'),
      ],
    ];
  }

}
