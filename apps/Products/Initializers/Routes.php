<?php

namespace Hubleto\App\Community\Products\Initializers;

use Hubleto\App\Community\Products\Controllers;

/**
 * Routes of the Products app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Products app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->crud('products', Controllers\Products::class);
    $this->router()->crud('products/categories', Controllers\Categories::class);
    $this->router()->crud('products/groups', Controllers\Groups::class);
    $this->router()->crud('products/units', Controllers\Units::class);
  }

}
