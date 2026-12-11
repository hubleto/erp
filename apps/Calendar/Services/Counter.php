<?php

namespace Hubleto\App\Community\Calendar\Services;

use Hubleto\App\Community\Calendar\Controllers;
use Hubleto\Erp\Core;

class Counter extends Core
{

  /**
   * [Description for missedIncompleteActivities]
   *
   * @return int
   * 
   */
  public function missedIncompleteActivities(array|null $sources): int
  {
    /** @var Controllers\Api\GetCalendarEvents */
    $getCalendarEvents = $this->getController(Controllers\Api\GetCalendarEvents::class);

    $missedActivities = $getCalendarEvents->loadEventsFromMultipleCalendars(
      "2000-01-01",
      date("Y-m-d"),
      ['fCompleted' => 1, 'idUser' => $this->authProvider()->getUserId()],
      $sources
    );

    return count($missedActivities);
  }

}
