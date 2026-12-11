<?php

namespace Hubleto\App\Community\Deals\Services;

use Hubleto\App\Community\Deals\Models;
use Hubleto\Erp\Core;

class Counter extends Core
{

  /**
   * [Description for queryForOpenDealsWithoutFuturePlan]
   *
   * @param array|null $includeRelations Relations to load. Pass [] when only counting.
   *
   * @return mixed
   *
   */
  public function queryForOpenDealsWithoutFuturePlan(array|null $includeRelations = null): mixed
  {
    $mDeal = $this->getModel(Models\Deal::class);

    return $mDeal->record->prepareReadQuery(null, 0, $includeRelations)
      ->whereDoesntHave('ACTIVITIES', function($q) {
        $q->where('completed', false);
        $q->whereDate('date_start', '>=', date("Y-m-d"));
      })
      ->where($mDeal->table . '.is_closed', false)
    ;

  }

  /**
   * [Description for openDealsWithoutFuturePlan]
   *
   * @return int
   * 
   */
  public function openDealsWithoutFuturePlan(): int
  {
    return $this->queryForOpenDealsWithoutFuturePlan([])->count();
  }

}
