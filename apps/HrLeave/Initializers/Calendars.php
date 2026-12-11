<?php

namespace Hubleto\App\Community\HrLeave\Initializers;

use Hubleto\App\Community\HrLeave\Calendar;

/**
 * Calendars of the HrLeave app (Calendar app). Registered by Loader::init().
 */
class Calendars extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers calendars of the app in the calendar manager.
   *
   * @param \Hubleto\Erp\App $app The HrLeave app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $calendarManager = $this->getService(\Hubleto\App\Community\Calendar\Manager::class);
    if ($calendarManager) {
      $calendarManager->addCalendar($this->app, 'hr-leave', Calendar::class);
    }
  }

}
