<?php

namespace Hubleto\App\Community\Auth\Extendibles;

use Hubleto\App\Community\Auth\Automats\Triggers\OnAfterUserSignIn;

/**
 * Triggers of automats provided by the Auth app. Used only when the Automat app is enabled.
 * See Extendibles/AutomatTriggers.php of the Automat app for the format.
 */
class AutomatTriggers extends \Hubleto\Framework\Extendible
{

  public function getItems(): array
  {
    return [
      [
        'trigger' => OnAfterUserSignIn::TRIGGER,
        'listener' => OnAfterUserSignIn::class,
        'title' => $this->app->translate('A user signs in'),
        'icon' => 'fas fa-right-to-bracket',
        'description' => $this->app->translate(
          'Any user signs in. Conditions and actions get the profile of the user (login, name, email, type, ...) '
          . 'and details of the sign-in (time, IP address, browser).'
        ),
        'summary' => $this->app->translate('any user signs in'),
        // keys of the profile returned by AuthProvider::normalizeUserProfile()
        'fields' => [
          [ 'value' => 'id', 'label' => $this->app->translate('User ID') . ' (id)' ],
          [ 'value' => 'login', 'label' => $this->app->translate('Login') . ' (login)' ],
          [ 'value' => 'email', 'label' => $this->app->translate('Email') . ' (email)' ],
          [ 'value' => 'first_name', 'label' => $this->app->translate('First name') . ' (first_name)' ],
          [ 'value' => 'last_name', 'label' => $this->app->translate('Last name') . ' (last_name)' ],
          [ 'value' => 'type', 'label' => $this->app->translate('Type') . ' (type): 1 = Administrator, 2 = Chief Officer, 3 = Manager, 4 = Employee, 5 = Assistant, 6 = External' ],
          [ 'value' => 'position', 'label' => $this->app->translate('Position') . ' (position)' ],
          [ 'value' => 'language', 'label' => $this->app->translate('Language') . ' (language)' ],
          [ 'value' => 'timezone', 'label' => $this->app->translate('Timezone') . ' (timezone)' ],
          [ 'value' => 'id_active_company', 'label' => $this->app->translate('Active company ID') . ' (id_active_company)' ],
          [ 'value' => 'ACTIVE_COMPANY.name', 'label' => $this->app->translate('Active company > Name') . ' (ACTIVE_COMPANY.name)' ],
          [ 'value' => 'is_active', 'label' => $this->app->translate('Active') . ' (is_active)' ],
          [ 'value' => 'password_last_change', 'label' => $this->app->translate('Last password change') . ' (password_last_change)' ],
        ],
        'arguments' => [
          [ 'name' => 'user', 'description' => $this->app->translate('Profile of the signed-in user. Also available as the saved record.') ],
          [ 'name' => 'signIn', 'description' => $this->app->translate('Date and time, IP address and browser of the sign-in.') ],
        ],
        'noConditionsText' => $this->app->translate('No conditions yet. Without conditions, the actions run every time any user signs in.'),
      ],
    ];
  }

}
