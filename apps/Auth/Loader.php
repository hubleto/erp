<?php

namespace Hubleto\App\Community\Auth;

use Hubleto\Framework\DependencyInjection;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   * 
   */
  public function init(): void
  {
    parent::init();

    $this->setConfigAsInteger('sidebarOrder', 0);

    // routes
    $this->getService(Routes::class)->init($this);

    DependencyInjection::setServiceProviders([
      \Hubleto\Framework\Services\AuthProvider::class => AuthProvider::class,
      \Hubleto\Framework\Controllers\SignIn::class => Controllers\SignIn::class,
      \Hubleto\Framework\Models\User::class => \Hubleto\App\Community\Auth\Models\User::class,
    ]);

    $this->authProvider()->init();

    // listener of the trigger of automats (Automat app)
    $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class)->addTriggerListener(Automats\Triggers\OnAfterUserSignIn::TRIGGER, Automats\Triggers\OnAfterUserSignIn::class);
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\User::class)->upgradeSchema();
      $this->getModel(Models\Token::class)->upgradeSchema();
      $this->getModel(Models\UserHasToken::class)->upgradeSchema();
      $this->getModel(Models\UserRole::class)->upgradeSchema();
      $this->getModel(Models\UserHasRole::class)->upgradeSchema();

      // default roles have fixed ids (Models\UserRole::ROLE_*), create only those which do not exist yet
      $mUserRole = $this->getModel(Models\UserRole::class);
      $defaultRoles = [
        [
          'id' => Models\UserRole::ROLE_ADMINISTRATOR,
          'role' => $this->translate('Administrator'),
          'description' => $this->translate('Can do anything.'),
          'grant_all' => true,
          'is_default' => true,
        ],
        [
          'id' => Models\UserRole::ROLE_CHIEF_OFFICER,
          'role' => $this->translate('Chief Officer (default permissions)'),
          'description' => $this->translate('Can read all data and can modify most of the data. Does not have access to settings.'),
          'grant_all' => false,
          'is_default' => true,
        ],
        [
          'id' => Models\UserRole::ROLE_MANAGER,
          'role' => $this->translate('Manager (default permissions)'),
          'description' => $this->translate('Can read and modify all data that he/she owns or is manager.'),
          'grant_all' => false,
          'is_default' => true,
        ],
        [
          'id' => Models\UserRole::ROLE_EMPLOYEE,
          'role' => $this->translate('Employee (default permissions)'),
          'description' => $this->translate('In general, can read or modify only data that he/she owns.'),
          'grant_all' => false,
          'is_default' => true,
        ],
        [
          'id' => Models\UserRole::ROLE_ASSISTANT,
          'role' => $this->translate('Assistant (default permissions)'),
          'description' => $this->translate('Very similar to employee, but may be more limited in some certain situations.'),
          'grant_all' => false,
          'is_default' => true,
        ],
        [
          'id' => Models\UserRole::ROLE_EXTERNAL,
          'role' => $this->translate('External (default permissions)'),
          'description' => $this->translate('By default should not have access to anything. Access permissions must be enabled in settings by administrator.'),
          'grant_all' => false,
          'is_default' => true,
        ],
      ];

      foreach ($defaultRoles as $defaultRole) {
        if (!$mUserRole->record->where('id', $defaultRole['id'])->exists()) {
          $mUserRole->record->recordCreate($defaultRole, true);
        }
      }

    }
  }

  public function getWelcomeScreenMessages(): array
  {
    $messages = [];
    $user = $this->authProvider()->getUser();
    $passwordChangePeriodDays = $this->config()->getAsInteger('passwordChangePeriod', 90);
    $passwordChangePeriodSeconds = $passwordChangePeriodDays * 3600*24;

    if (strtotime($user['password_last_change']) <= 1000) {
      $messages[] = [
        'class' => 'warning',
        'icon' => 'fas fa-shield',
        'content' => '
          <b>' . $this->translate('You are using default password.') . '</b><br/>
          ' . $this->translate('Change it to improve your security.') . '
        ',
        'button' => '
          <a class="btn btn-primary" href="settings/update-password">
            <span class="icon"><i class="fas fa-shield"></i></span>
            <span class="text">' . $this->translate('Change your default password') . '</span>
          </a>
        ',
      ];
    } else if (strtotime($user['password_last_change']) <= time() - $passwordChangePeriodSeconds) {
      $messages[] = [
        'class' => 'warning',
        'icon' => 'fas fa-shield',
        'content' => '
          <b>' . $this->translate('You did not change your password for more than {{ days }} days.', ['days' => $passwordChangePeriodDays]) . '</b><br/>
          ' . $this->translate('Change it to improve your security.') . '
        ',
        'button' => '
          <a class="btn btn-primary" href="settings/update-password">
            <span class="icon"><i class="fas fa-shield"></i></span>
            <span class="text">' . $this->translate('Change your password') . '</span>
          </a>
        ',
      ];
    }

    return $messages;
  }

}
