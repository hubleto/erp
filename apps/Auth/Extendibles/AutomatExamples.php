<?php

namespace Hubleto\App\Community\Auth\Extendibles;

use Hubleto\App\Community\Auth\Automats\Triggers\OnAfterUserSignIn;
use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;

/**
 * Examples of automats for sign-ins. See Automat app, Extendibles/AutomatExamples.php.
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
        'trigger' => OnAfterUserSignIn::TRIGGER,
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
