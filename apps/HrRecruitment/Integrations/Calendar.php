<?php

namespace Hubleto\App\Community\HrRecruitment\Integrations;

use Hubleto\App\Community\HrRecruitment\Calendar as AppCalendar;

/**
 * Calendars of the HrRecruitment app (Calendar app). Initialized by the Calendar app when it needs it.
 */
class Calendar extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers calendars of the app in the calendar manager.
   *
   * @param \Hubleto\Erp\App $app The HrRecruitment app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    $calendarIntegrations = $this->getService(\Hubleto\App\Community\Calendar\Services\Integrations::class);
    if ($calendarIntegrations) {
      $calendarIntegrations->addCalendar($this->app, 'hr-interviews', AppCalendar::class);
    }
  }

}
