<?php

namespace Hubleto\App\Community\Cashdesk\Initializers;

use Hubleto\App\Community\Cashdesk\Controllers;

/**
 * Routes of the Cashdesk app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The Cashdesk app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^cashdesk\/?$/' => Controllers\Home::class,

      '/^cashdesk\/cash-registers(\/(?<recordId>\d+))?\/?$/' => Controllers\CashRegisters::class,
      '/^cashdesk\/cash-registers\/add\/?$/' => ['controller' => Controllers\CashRegisters::class, 'vars' => ['recordId' => -1]],

      '/^cashdesk\/receipts(\/(?<recordId>\d+))?\/?$/' => Controllers\Receipts::class,
      '/^cashdesk\/receipts\/add\/?$/' => ['controller' => Controllers\Receipts::class, 'vars' => ['recordId' => -1]],
    ]);
  }

}
