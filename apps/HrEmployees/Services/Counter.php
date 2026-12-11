<?php

namespace Hubleto\App\Community\HrEmployees\Services;

use Hubleto\App\Community\HrEmployees\Models;
use Hubleto\Erp\Core;

class Counter extends Core
{
  public function activeEmployees(): int
  {
    $mEmployee = $this->getModel(Models\Employee::class);

    return $mEmployee->record->prepareReadQuery(null, 0, [])
      ->where($mEmployee->table . '.employment_status', $this->translate('Active'))
      ->count();
  }
}