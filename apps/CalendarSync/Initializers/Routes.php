<?php

namespace Hubleto\App\Community\CalendarSync\Initializers;

use Hubleto\App\Community\CalendarSync\Controllers\Google;
use Hubleto\App\Community\CalendarSync\Controllers\Home;
use Hubleto\App\Community\CalendarSync\Controllers\Ics;

/**
 * Routes of the CalendarSync app. Registered by Loader::init().
 */
class Routes extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers routes of the app in the router.
   *
   * @param \Hubleto\Erp\App $app The CalendarSync app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $this->router()->get([
      '/^settings\/calendar-sources\/google\/?$/' => Google::class,
      '/^settings\/calendar-sources\/?$/' => Home::class,
      '/^settings\/calendar-sources\/ics\/?$/' => Ics::class,
    ]);
  }

}
