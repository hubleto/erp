<?php

namespace Hubleto\App\Community\Auth\Initializers;

use Hubleto\App\Community\Auth\Controllers;

/**
 * Routes of the Auth app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Auth app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
//      '/^api\/?$/' => Controllers\Home::class,
      '/^sign-in$/' => Controllers\SignIn::class,
      '/^reset-password$/' => Controllers\ResetPassword::class,
      '/^forgot-password$/' => Controllers\ForgotPassword::class,
    ]);
  }

}
