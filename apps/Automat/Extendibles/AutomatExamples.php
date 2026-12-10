<?php

namespace Hubleto\App\Community\Automat\Extendibles;

use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Models\Automat;

/**
 * Examples of automats shown in the "Examples" tab of the automat form.
 *
 * Any app can provide its own examples by creating `Extendibles/AutomatExamples.php`
 * with the same structure. They are loaded by `automats/api/get-examples`.
 *
 * Each example: name, title, description, trigger, model (record model class, '' = any),
 * conditions ([ ['evaluator' => class, 'arguments' => [...]], ... ]),
 * actions ([ ['action' => class, 'arguments' => [...]], ... ]).
 */
class AutomatExamples extends \Hubleto\Framework\Extendible
{
  public function getItems(): array
  {
    return [
      [
        'name' => $this->app->translate('Notify administrator about sign-ins'),
        'title' => $this->app->translate('Send an email to the administrator when a user signs in'),
        'description' => $this->app->translate(
          'Every time a user signs in, all administrators receive an email with information about the user '
          . '(name, login, email, type, ...) and the sign-in (time, IP address, browser). '
          . 'The extra argument "note" shows how to add your own values to the email. '
          . 'Add a condition (e.g. field "type" is not equal to 1) to skip sign-ins of administrators.'
        ),
        'trigger' => Automat::TRIGGER_ON_AFTER_USER_SIGN_IN,
        'model' => '',
        'conditions' => [],
        'actions' => [
          [
            'action' => SendEmailToAdministrator::class,
            'arguments' => [
              'subject' => $this->app->translate('A user signed in'),
              'note' => $this->app->translate('Contact the user if this sign-in is unexpected.'),
            ],
          ],
        ],
      ],
    ];
  }
}
