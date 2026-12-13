<?php

namespace Hubleto\App\Community\Logs\Models\RecordManagers;

use Hubleto\App\Community\Auth\Models\RecordManagers\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecordLog extends \Hubleto\Erp\RecordManager
{
  public $table = 'logs_records';

  /**
   * User who created, updated or deleted the record.
   *
   * @return BelongsTo<User, covariant RecordLog>
   */
  public function USER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_user', 'id');
  }
}
