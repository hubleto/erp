<?php

namespace Hubleto\App\Community\Api\Services;

use Hubleto\App\Community\Api\Models;
use Hubleto\Erp\Core;

class Counter extends Core
{

  /**
   * [Description for keysExpiringSoon]
   *
   * @return int
   * 
   */
  public function keysExpiringSoon(): int
  {
    $mKey = $this->getModel(Models\Key::class);
    return $mKey->record->prepareReadQuery(null, 0, [])
      ->where('is_enabled')
      ->where('valid_until', '<=', date("Y-m-d", strtotime("+14 days")))
      ->count()
    ;
  }

  /**
   * [Description for keysExpired]
   *
   * @return int
   * 
   */
  public function keysExpired(): int
  {
    $mKey = $this->getModel(Models\Key::class);
    return $mKey->record->prepareReadQuery(null, 0, [])
      ->where('is_enabled')
      ->where('valid_until', '<', date("Y-m-d"))
      ->count()
    ;
  }

}
