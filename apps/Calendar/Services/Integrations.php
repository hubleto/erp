<?php

namespace Hubleto\App\Community\Calendar\Services;

class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  /** @var array<string, \Hubleto\Erp\Calendar> */
  protected array $calendars = [];

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void
  {
  }

  /**
   * Loads integrations of all enabled apps with the Calendar app (their Integrations\Calendar classes).
   * Called by getters before they read registered items.
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void
  {
    $this->appManager()->initIntegrations('Calendar');
  }

  public function addCalendar(\Hubleto\Framework\Interfaces\AppInterface $app, string $source, string $calendarClass): void
  {
    $calendar = $this->getService($calendarClass);
    $calendarConfig = $calendar->getCalendarConfig();
    $calendar->setColor($app->configAsString('calendarColor', $calendarConfig['color'] ?? '#000000'));
    $calendar->setApp($app);
    if ($calendar instanceof \Hubleto\Erp\Calendar) {
      $this->calendars[$source] = $calendar;
    }
  }

  /**
   * [Description for getCalendars]
   *
   * @return array
   * 
   */
  public function getCalendars(): array
  {
    $this->lazyLoadIntegrations();
    return $this->calendars;
  }

  /**
   * [Description for getCalendarsSorted]
   *
   * @return array
   * 
   */
  public function getCalendarsSorted(): array
  {
    $this->lazyLoadIntegrations();
    $calendars = $this->calendars;

    uasort($calendars, function($a, $b) {
      $cfgA = $a->getCalendarConfig();
      $cfgB = $b->getCalendarConfig();
      return ($cfgA['position'] ?? 0) > ($cfgB['position'] ?? 0);
    });

    return $calendars;
  }

  /**
   * [Description for getCalendar]
   *
   * @param string $calendarClass
   * 
   * @return \Hubleto\Erp\Calendar
   * 
   */
  public function getCalendar(string $calendarClass): \Hubleto\Erp\Calendar
  {
    $this->lazyLoadIntegrations();
    return $this->calendars[$calendarClass];
  }

}
