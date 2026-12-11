<?php

namespace Hubleto\App\Community\Crypto\Initializers;

use Hubleto\App\Community\Crypto\Controllers;

/**
 * Routes of the Crypto app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Crypto app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^crypto\/?$/' => Controllers\Dashboard::class,
    ]);
  }

}
