<?php

namespace Hubleto\App\Community\Leads\Services;

use Hubleto\App\Community\Leads\Models;
use Hubleto\Erp\Core;

class Counter extends Core
{

  /**
   * [Description for queryForOpenLeadsWithoutFuturePlan]
   *
   * @param array|null $includeRelations Relations to load. Pass [] when only counting.
   *
   * @return mixed
   *
   */
  public function queryForOpenLeadsWithoutFuturePlan(array|null $includeRelations = null): mixed
  {
    $mLead = $this->getModel(Models\Lead::class);

    return $mLead->record->prepareReadQuery(null, 0, $includeRelations)
      ->whereDoesntHave('ACTIVITIES', function($q) {
        $q->where('completed', false);
        $q->whereDate('date_start', '>=', date("Y-m-d"));
      })
      ->where($mLead->table . '.is_closed', false)
    ;

  }

  /**
   * [Description for openLeadsWithoutFuturePlan]
   *
   * @return int
   * 
   */
  public function openLeadsWithoutFuturePlan(): int
  {
    return $this->queryForOpenLeadsWithoutFuturePlan([])->count();
  }

}
