<?php

namespace Hubleto\App\Community\Calendar;

use DateTime;
use Hubleto\App\Community\Calendar\Models\Activity;

class Calendar extends \Hubleto\Erp\Calendar
{

  public function getCalendarConfig(): array
  {
    return [
      'position' => 0,
      'color' => '#000000',
      'title' => $this->translate('Default'),
      'addNewActivityButtonText' => $this->translate('Add a simple event'),
      'formComponent' => 'CalendarFormActivity',
    ];
  }

  /**
   * Read query for loadEvents(). With 'includeOtherUsers' in the filter, records of other users are included too.
   * Only GetCalendarEvents sets it, for users permitted in the Calendar settings.
   * Relations of the model are not loaded (loading them is slow). Calendars load the relations
   * they need for their events with ->with().
   */
  public function prepareReadQueryForFilter(\Hubleto\Erp\RecordManager $recordManager, array $filter): mixed
  {
    $includeOtherUsers = $filter['includeOtherUsers'] ?? false;

    if ($includeOtherUsers) {
      return $recordManager->prepareReadQueryOfAllUsers(null, 0, []);
    } else {
      return $recordManager->prepareReadQuery(null, 0, []);
    }
  }

  public function prepareLoadActivityQuery(Activity $mActivity, int $id): mixed
  {
    return $mActivity->record->prepareReadQuery()->where("{$mActivity->table}.id", $id);
  }

  /**
   * [Description for prepareLoadActivitiesQuery]
   *
   * @param Activity $mActivity
   * @param string $dateStart
   * @param string $dateEnd
   * @param array $filter
   * 
   * @return mixed
   * 
   */
  public function prepareLoadActivitiesQuery(
    Activity $mActivity,
    string $dateStart,
    string $dateEnd,
    array $filter = []
  ): mixed
  {
    // Recurring activities are included if any of their dates (`recurrence.dates`) is within the range.
    // For short ranges (calendar views), each day of the range is checked. Longer ranges (e.g. missed
    // activities since 2000) would need thousands of conditions, which makes the query very slow. For them,
    // the range of the recurrence dates (they are in ascending order) is compared with the range instead.
    $maxDaysCheckedOneByOne = 62;

    $dates = [];
    $tsStart = strtotime($dateStart);
    $tsEnd = strtotime($dateEnd);
    $checkDaysOneByOne = ($tsEnd - $tsStart) <= $maxDaysCheckedOneByOne * 24*60*60;
    if ($checkDaysOneByOne) {
      for ($ts = $tsStart; $ts < $tsEnd; $ts += 24*60*60) {
        $dates[] = date('Y-m-d', $ts);
      }
    }

    $query = $this->prepareReadQueryForFilter($mActivity->record, $filter)
      ->with('ACTIVITY_TYPE')
    ;

    $query->where(function($q1) use ($mActivity, $dateStart, $dateEnd, $dates, $checkDaysOneByOne) {
      $q1->orWhere(function ($q2) use ($mActivity, $dateStart, $dateEnd) {
        $q2->whereRaw("
            (`{$mActivity->table}`.`date_start` >= ? AND `{$mActivity->table}`.`date_start` <= ?)
            OR (`{$mActivity->table}`.`date_end` >= ? AND `{$mActivity->table}`.`date_end` <= ?)
            OR (`{$mActivity->table}`.`date_start` <= ? AND `{$mActivity->table}`.`date_end` >= ?)
          ",
          [$dateStart, $dateEnd, $dateStart, $dateEnd, $dateStart, $dateEnd]
        );
      });
      if ($checkDaysOneByOne) {
        foreach ($dates as $date) {
          $q1->orWhereRaw('JSON_CONTAINS(`' . $mActivity->table . '`.`recurrence`, \'"' . $date . '"\', "$.dates")');
        }
      } else {
        $recurrence = '`' . $mActivity->table . '`.`recurrence`';
        $q1->orWhereRaw("
            JSON_LENGTH({$recurrence}, '$.dates') > 0
            AND JSON_UNQUOTE(JSON_EXTRACT({$recurrence}, '$.dates[0]')) <= ?
            AND JSON_UNQUOTE(JSON_EXTRACT({$recurrence}, CONCAT('$.dates[', JSON_LENGTH({$recurrence}, '$.dates') - 1, ']'))) >= ?
          ",
          [$dateEnd, $dateStart]
        );
      }
    });

    if (isset($filter['idUser']) && $filter['idUser'] > 0) {
      $query = $mActivity->record->whereActivityIsForUser($query, (int) $filter['idUser']);
    }
    if (isset($filter['fCompleted']) && $filter['fCompleted'] > 0) {
      $query = $query->where('completed', $filter['fCompleted'] == 2);
    }
    if (isset($filter['all_day'])) {
      $query = $query->where('all_day', $filter['all_day']);
    }
    if (isset($filter['fOwnership']) && $filter["fOwnership"] == 1) {
      $query = $mActivity->record->whereActivityIsForUser($query, (int) $this->authProvider()->getUserId());
    }

    return $query;
  }

  public function convertActivitiesToEvents(string $source, array $activities, \Closure $detailsCallback): array
  {
    $events = [];
    $eventKey = 0;

    foreach ($activities as $key => $activity) { //@phpstan-ignore-line
      $recurrence = @json_decode($activity['recurrence'], true);
      $diffDays = 0;

      if (is_array($recurrence) && is_array($recurrence['dates'])) {
        $dates = $recurrence['dates'];

        // calculate the difference in days, if the original activity with recurrence has more than a day
        if ($recurrence && ($activity['date_start'] != $activity['date_end'])) {
          $dStart = new DateTime($activity['date_start']);
          $dEnd = new DateTime($activity['date_end']);
          $difference = $dStart->diff($dEnd);
          $diffDays = $difference->days;
        }

      } else {
        $dates = [ $activity['date_start'] ];
      }
      foreach ($dates as $date) {
        $dStart = date("Y-m-d", strtotime($date));
        $tStart = (string) ($activity['time_start'] ?? '');

        //add the diffirence in days to the recurring activities
        if ($recurrence) {
          $dEnd = date("Y-m-d", strtotime($date . " +" . $diffDays . " days" ));
        } else {
          $dEnd = date("Y-m-d", strtotime($activity['date_end']));
        }
        $tEnd = (string) ($activity['time_end'] ?? '');

        $events[$eventKey]['id'] = (int) ($activity['id'] ?? 0);

        if ($tStart != '') {
          $events[$eventKey]['start'] = $dStart . " " . $tStart;
        } else {
          $events[$eventKey]['start'] = $dStart;
        }

        if ($dEnd != '') {
          if ($tEnd != '') {
            $events[$eventKey]['end'] = $dEnd . " " . $tEnd;
          } else {
            $events[$eventKey]['end'] = $dEnd;
          }
        } elseif ($tEnd != '') {
          $events[$eventKey]['end'] = $dStart . " " . $tEnd;
        }

        $longerThanDay = ((!empty($dStart) && !empty($dEnd)) && ($dStart != $dEnd));

        // fix for fullCalendar not showing the last date of an event longer than one day
        if ((!empty($dStart) && !empty($dEnd) && $longerThanDay)) {
          $events[$eventKey]['end'] = date("Y-m-d", strtotime("+ 1 day", strtotime($dEnd)));
        }

        $events[$eventKey]['allDay'] = ($activity['all_day'] ?? 0) == 1 || $tStart == null ? true : false || $longerThanDay;
        $events[$eventKey]['title'] = (string) ($activity['subject'] ?? '');
        $events[$eventKey]['backColor'] = (string) ($activity['color'] ?? '');
        $events[$eventKey]['color'] = $activity['completed'] ? '#DDDDDD' : $this->color;
        $events[$eventKey]['type'] = (int) ($activity['activity_type'] ?? 0);
        $events[$eventKey]['source'] = $source; //'customers';
        $events[$eventKey]['details'] = $detailsCallback($activity);
        $events[$eventKey]['id_owner'] = $activity['id_owner'] ?? 0;
        $events[$eventKey]['completed'] = $activity['completed'] ?? 0;
        $events[$eventKey]['owner'] = $activity['_LOOKUP[id_owner]'] ?? '';
        $eventKey++;
      }
    }

    return $events;
  }

  public function loadEvent(int $id): array
  {
    return $this->prepareLoadActivityQuery($this->getModel(Models\Activity::class), $id)->first()?->toArray();
  }

  public function loadEvents(string $dateStart, string $dateEnd, array $filter = []): array
  {
    return $this->convertActivitiesToEvents(
      'calendar',
      $this->prepareLoadActivitiesQuery($this->getService(Activity::class), $dateStart, $dateEnd, $filter)->get()?->toArray(),
      function (array $activity) { return ''; }
    );
  }

}
