<?php

namespace Hubleto\App\Community\HrRecruitment\Services;

use Hubleto\App\Community\HrRecruitment\Models;
use Hubleto\Erp\Core;

class Counter extends Core
{
  public function inProgressApplications(): int
  {
    $mApplication = $this->getModel(Models\Application::class);

    return $mApplication->record->prepareReadQuery(null, 0, [])
      ->whereHas('WORKFLOW_STEP', function ($query) {
        $query->whereNotIn('tag', ['hr-recruitment-hired', 'hr-recruitment-rejected']);
      })
      ->count();
  }
}