<?php

namespace Hubleto\App\Community\Calendar\Controllers\Api;

class GetCalendarEvents extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'start' => ['type' => 'string', 'description' => 'Start of the period (date and time). Used only together with end. Default: now.'],
    'end' => ['type' => 'string', 'description' => 'End of the period (date and time). Used only together with start. Default: in one day.'],
    'fOwnership' => ['type' => 'integer', 'description' => '1 = only events of the user.'],
    'fCompleted' => ['type' => 'integer', 'description' => '0 = all events, 1 = not completed, 2 = completed.', 'enum' => [0, 1, 2]],
    'fUser' => ['type' => 'integer', 'description' => '0 = the usual calendar, -1 = all users, ID of a user = calendar of that user. Only for users who may view other calendars.'],
    'calendar' => ['type' => 'string', 'description' => 'Calendar to read the events from. If not set, the events of all calendars in calendars are returned.'],
    'id' => ['type' => 'integer', 'description' => 'ID of one event of the calendar to return.'],
    'calendars' => ['type' => 'array', 'description' => 'Calendars to read the events from, if calendar is not set.'],
  ];

  public string $dateStart = '';
  public string $dateEnd = '';

  public function __construct()
  {
    parent::__construct();

    if ($this->router()->isUrlParam("start") && $this->router()->isUrlParam("end")) {
      $dateStart = date("Y-m-d H:i:s", (int) strtotime($this->router()->urlParamAsString("start")));
      $dateEnd = date("Y-m-d H:i:s", (int) strtotime($this->router()->urlParamAsString("end")));
    } else {
      $dateStart = date("Y-m-d H:i:s");
      $dateEnd = date("Y-m-d H:i:s", strtotime("+1 day"));
    }

    $this->dateStart = $dateStart;
    $this->dateEnd = $dateEnd;

  }

  /**
   * [Description for renderJson]
   *
   * @return array
   * 
   */
  public function renderJson(): array
  {
    $filter = [
      'fOwnership' => $this->router()->urlParamAsInteger('fOwnership'),
      'fCompleted' => $this->router()->urlParamAsInteger('fCompleted'),
    ];

    /** @var \Hubleto\App\Community\Calendar\Loader $calendarApp */
    $calendarApp = $this->getService(\Hubleto\App\Community\Calendar\Loader::class);

    // fUser: 0 = the usual calendar, -1 = all users, a user id = that user's calendar.
    $fUser = $this->router()->urlParamAsInteger('fUser');
    if ($fUser != 0 && $calendarApp->activeUserCanViewOtherCalendars()) {
      $filter['includeOtherUsers'] = true;
      $filter['fOwnership'] = 0;
      if ($fUser > 0) $filter['idUser'] = $fUser;
    }

    if ($this->router()->isUrlParam('calendar')) {

      /** @var \Hubleto\App\Community\Calendar\Services\Integrations $calendarIntegrations */
      $calendarIntegrations = $this->getService(\Hubleto\App\Community\Calendar\Services\Integrations::class);

      $calendar = $calendarIntegrations->getCalendar($this->router()->urlParamAsString('calendar'));
      if ($this->router()->isUrlParam('id')) {
        $event = (array) $calendar->loadEvent($this->router()->urlParamAsInteger('id'));
        $event['SOURCEFORM'] = $calendar->getCalendarConfig()["formComponent"] ?? null;

        return $event;

      } else {
        $events = (array) $calendar->loadEvents($this->dateStart, $this->dateEnd, $filter);
        return $this->markEventsOfOtherUsersAsReadonly($events, $filter);
      }
    } else {
      return $this->loadEventsFromMultipleCalendars(
        $this->dateStart,
        $this->dateEnd,
        $filter,
        $this->router()->urlParamAsArray('calendars')
      );
    }
  }

  /**
   * [Description for loadEventsFromMultipleCalendars]
   *
   * @param string $dateStart
   * @param string $dateEnd
   * @param array $filter
   * @param array|null|null $sources
   * 
   * @return array
   * 
   */
  public function loadEventsFromMultipleCalendars(
    string $dateStart,
    string $dateEnd,
    array $filter = [],
    array|null $sources = null
  ): array {

    $events = [];

    /** @var \Hubleto\App\Community\Calendar\Services\Integrations $calendarIntegrations */
    $calendarIntegrations = $this->getService(\Hubleto\App\Community\Calendar\Services\Integrations::class);

    foreach ($calendarIntegrations->getCalendars() as $source => $calendar) {
      if ($sources !== null && !in_array($source, $sources)) {
        continue;
      }

      $calEvents = (array) $calendar->loadEvents($dateStart, $dateEnd, $filter);
      foreach ($calEvents as $key => $value) {
        $calEvents[$key]['SOURCEFORM'] = $calendar->getCalendarConfig()["formComponent"] ?? null;
        $calEvents[$key]['icon'] = $calendar->getCalendarConfig()["icon"] ?? null;
      }
      $events = array_merge($events, $this->markEventsOfOtherUsersAsReadonly($calEvents, $filter));
    }

    return $events;
  }

  /**
   * Activities of other users can only be viewed. Their forms would not load them.
   *
   * @param array<mixed> $events
   * @param array<mixed> $filter
   *
   * @return array<mixed>
   */
  private function markEventsOfOtherUsersAsReadonly(array $events, array $filter): array
  {
    $includeOtherUsers = $filter['includeOtherUsers'] ?? false;
    if (!$includeOtherUsers) return $events;

    $idActiveUser = $this->authProvider()->getUserId();
    foreach ($events as $key => $event) {
      $isEventOfOtherUser = ($event['id_owner'] ?? 0) != $idActiveUser;
      if ($isEventOfOtherUser) $events[$key]['readonly'] = true;
    }

    return $events;
  }
}
