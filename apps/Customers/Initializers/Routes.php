<?php

namespace Hubleto\App\Community\Customers\Initializers;

use Hubleto\App\Community\Customers\Controllers;

/**
 * Routes of the Customers app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Customers app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^customers\/api\/get-customer\/?$/' => Controllers\Api\GetCustomer::class,
      '/^customers\/api\/log-activity\/?$/' => Controllers\Api\LogActivity::class,

      '/^customers(\/(?<recordId>\d+))?\/?$/' => Controllers\Customers::class,
      '/^customers\/add\/?$/' => ['controller' => Controllers\Customers::class, 'vars' => ['recordId' => -1]],
      '/^customers\/tags\/?$/' => Controllers\Tags::class,
    ]);
  }

}
