<?php

namespace Hubleto\App\Community\Customers\Integrations;

use Hubleto\App\Community\Customers\Calendar as AppCalendar;

/**
 * Calendars of the Customers app (Calendar app). Initialized by the Calendar app when it needs it.
 */
class Calendar extends \Hubleto\Erp\Core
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

    /** @var \Hubleto\App\Community\Calendar\Services\Integrations $calendarIntegrations */
    $calendarIntegrations = $this->getService(\Hubleto\App\Community\Calendar\Services\Integrations::class);
    $calendarIntegrations->addCalendar($this->app, 'customers', AppCalendar::class);
  }

}
