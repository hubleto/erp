<?php

namespace Hubleto\App\Community\Shops\Initializers;

use Hubleto\App\Community\Shops\Controllers;

/**
 * Routes of the Shops app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Shops app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('shops', Controllers\Shops::class);
  }

}
