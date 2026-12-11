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

    $calendarIntegrations = $this->getService(\Hubleto\App\Community\Calendar\Services\Integrations::class);
    if ($calendarIntegrations) {
      $calendarIntegrations->addCalendar($this->app, 'hr-leave', AppCalendar::class);
    }
  }

}
