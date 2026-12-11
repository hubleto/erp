<?php

namespace Hubleto\App\Community\Deals\Integrations;

use Hubleto\App\Community\Deals\Calendar as AppCalendar;

/**
 * Calendars of the Deals app (Calendar app). Initialized by the Calendar app when it needs it.
 */
class Calendar extends \Hubleto\Erp\Core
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

    /** @var \Hubleto\App\Community\Calendar\Services\Integrations */
    $calendarIntegrations = $this->getService(\Hubleto\App\Community\Calendar\Services\Integrations::class);
    $calendarIntegrations->addCalendar($this->app, 'deals', AppCalendar::class);
  }

}
