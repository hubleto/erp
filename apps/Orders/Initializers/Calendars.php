<?php

namespace Hubleto\App\Community\Orders\Initializers;

use Hubleto\App\Community\Orders\Calendar;

/**
 * Calendars of the Orders app (Calendar app). Registered by Loader::init().
 */
class Calendars extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers calendars of the app in the calendar manager.
   *
   * @param \Hubleto\Erp\App $app The Orders app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Calendar\Manager $calendarManager */
    $calendarManager = $this->getService(\Hubleto\App\Community\Calendar\Manager::class);
    $calendarManager->addCalendar($this->app, 'orders', Calendar::class);
  }

}
