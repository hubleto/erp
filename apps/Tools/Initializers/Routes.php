<?php

namespace Hubleto\App\Community\Tools\Initializers;

use Hubleto\App\Community\Tools\Controllers;

/**
 * Routes of the Tools app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Tools app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^tools\/?$/' => Controllers\Dashboard::class,
    ]);
  }

}
