<?php

namespace Hubleto\App\Community\Settings;

/**
 * Routes of the Settings app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Settings app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('settings/users', Controllers\Users::class);
    $this->router()->crud('settings/currency-rates', Controllers\CurrencyRates::class);
    $this->router()->crud('settings/vat-rates', Controllers\VatRates::class);
    $this->router()->crud('settings/countries', Controllers\Countries::class);

    $this->router()->get([
      '/^settings\/?$/' => Controllers\Dashboard::class,
      '/^settings\/about-me\/?$/' => Controllers\AboutMe::class,
      '/^settings\/save-my-profile\/?$/' => Controllers\Api\SaveMyProfile::class,
      '/^settings\/update-password\/?$/' => Controllers\UpdatePassword::class,
      '/^settings\/apps\/?$/' => Controllers\Apps::class,
      '/^settings\/user-roles\/?$/' => Controllers\UserRoles::class,
      '/^settings\/companies\/?$/' => Controllers\Companies::class,
      '/^settings\/general\/?$/' => Controllers\General::class,
      '/^settings\/activity-types\/?$/' => Controllers\ActivityTypes::class,
      '/^settings\/currencies\/?$/' => Controllers\Currencies::class,
      '/^settings\/sidebar\/?$/' => Controllers\Sidebar::class,
      '/^settings\/permissions\/?$/' => Controllers\Permissions::class,
      '/^settings\/role-permissions\/?$/' => Controllers\RolePermissions::class,
      '/^settings\/teams\/?$/' => Controllers\Teams::class,
      '/^settings\/theme\/?$/' => Controllers\Theme::class,
      '/^settings\/localization\/?$/' => Controllers\Localization::class,
      '/^settings\/config\/?$/' => Controllers\Config::class,
      '/^settings\/get-permissions\/?$/' => Controllers\Api\GetPermissions::class,
      '/^settings\/save-permissions\/?$/' => Controllers\Api\SavePermissions::class,
      '/^settings\/access-to-apps\/?$/' => Controllers\AccessToApps::class,
      '/^settings\/get-access-to-apps\/?$/' => Controllers\Api\GetAccessToApps::class,
      '/^settings\/set-access-to-apps\/?$/' => Controllers\Api\SetAccessToApps::class,
      '/^settings\/update-default-permissions\/?$/' => Controllers\UpdateDefaultPermissions::class,
    ]);
  }

}
