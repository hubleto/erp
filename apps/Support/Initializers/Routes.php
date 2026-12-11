<?php

namespace Hubleto\App\Community\Support\Initializers;

use Hubleto\App\Community\Support\Controllers;

/**
 * Routes of the Support app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Support app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^support\/?$/' => Controllers\Dashboard::class,
    ]);
  }

}
