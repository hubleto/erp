<?php

namespace Hubleto\App\Community\Calendar\Services;

use Hubleto\App\Community\Calendar\Models\Activity;
use Hubleto\Erp\Core;

/**
 * Service for working with calendar events (activities) from other apps.
 *
 * Usage:
 *   $this->getService(\Hubleto\App\Community\Calendar\Services\ActivityManager::class)
 *     ->createActivity('Call the customer', '', date('Y-m-d'), $idUser);
 */
class ActivityManager extends Core
{

  /**
   * Creates an all-day event in the default calendar. The event is owned by the given user.
   *
   * @param string $subject
   * @param string $description
   * @param string $date Date of the event (Y-m-d).
   * @param int $idOwner User responsible for the event.
   * @param array $data Values of other columns (e.g. time_start, location, id_activity_type). They override the defaults.
   *
   * @return array Created event.
   */
  public function createActivity(string $subject, string $description, string $date, int $idOwner, array $data = []): array
  {
    if (trim($subject) == '') throw new \Exception('Cannot create a calendar event without a subject.');
    if ($idOwner <= 0) throw new \Exception('Cannot create a calendar event without a responsible user.');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) throw new \Exception('Invalid date of a calendar event: ' . $date);

    /** @var Activity */
    $mActivity = $this->getModel(Activity::class);

    return $mActivity->record->recordCreate(array_merge([
      'subject' => $subject,
      'description' => $description,
      'date_start' => $date,
      'date_end' => $date,
      'all_day' => true,
      'completed' => false,
      'for_everyone' => false,
      'id_owner' => $idOwner,
    ], $data));
  }

}
