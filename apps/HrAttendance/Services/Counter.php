<?php

namespace Hubleto\App\Community\HrAttendance\Services;

use Hubleto\App\Community\HrAttendance\Models;
use Hubleto\Erp\Core;

class Counter extends Core
{
  public function unapprovedRecords(): int
  {
    $mRecord = $this->getModel(Models\Attendance::class);

    return $mRecord->record->prepareReadQuery(null, 0, [])
      ->where($mRecord->table . '.is_approved', false)
      ->count();
  }
}