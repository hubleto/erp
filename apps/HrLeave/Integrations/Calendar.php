<?php

namespace Hubleto\App\Community\HrLeave\Integrations;

use Hubleto\App\Community\HrLeave\Calendar as AppCalendar;

/**
 * Calendars of the HrLeave app (Calendar app). Initialized by the Calendar app when it needs it.
 */
class Calendar extends \Hubleto\Erp\Core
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
      $calendarManager->addCalendar($this->app, 'hr-leave', AppCalendar::class);
    }
  }

}
