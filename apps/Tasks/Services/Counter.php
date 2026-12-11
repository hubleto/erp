<?php

namespace Hubleto\App\Community\Tasks\Services;

use Hubleto\App\Community\Tasks\Models;
use Hubleto\Erp\Core;

class Counter extends Core
{

  /**
   * [Description for myDueTodo]
   *
   * @return int
   * 
   */
  public function myDueTodo(): int
  {
    $mItem = $this->getModel(Models\Todo::class);
    return $mItem->record->prepareReadQuery(null, 0, [])
      ->where('tasks_todo.id_responsible', $this->authProvider()->getUserId())
      ->whereDate('tasks_todo.date_deadline', '<', date("Y-m-d"))
      ->where('tasks_todo.is_closed', false)
      ->count()
    ;
  }

}
