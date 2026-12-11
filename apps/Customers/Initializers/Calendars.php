<?php

namespace Hubleto\App\Community\Customers\Initializers;

use Hubleto\App\Community\Customers\Calendar;

/**
 * Calendars of the Customers app (Calendar app). Registered by Loader::init().
 */
class Calendars extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers calendars of the app in the calendar manager.
   *
   * @param \Hubleto\Erp\App $app The Customers app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Calendar\Manager $calendarManager */
    $calendarManager = $this->getService(\Hubleto\App\Community\Calendar\Manager::class);
    $calendarManager->addCalendar($this->app, 'customers', Calendar::class);
  }

}
