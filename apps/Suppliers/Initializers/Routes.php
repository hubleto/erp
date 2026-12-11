<?php

namespace Hubleto\App\Community\Suppliers\Initializers;

use Hubleto\App\Community\Suppliers\Controllers;

/**
 * Routes of the Suppliers app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Suppliers app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('suppliers', Controllers\Suppliers::class);
  }

}
