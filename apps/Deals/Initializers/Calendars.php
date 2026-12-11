<?php

namespace Hubleto\App\Community\Deals\Initializers;

use Hubleto\App\Community\Deals\Calendar;

/**
 * Calendars of the Deals app (Calendar app). Registered by Loader::init().
 */
class Calendars extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers calendars of the app in the calendar manager.
   *
   * @param \Hubleto\Erp\App $app The Deals app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Calendar\Manager */
    $calendarManager = $this->getService(\Hubleto\App\Community\Calendar\Manager::class);
    $calendarManager->addCalendar($this->app, 'deals', Calendar::class);
  }

}
