<?php

namespace Hubleto\App\Community\Logs\Models\RecordManagers;

use Hubleto\App\Community\Auth\Models\RecordManagers\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestLog extends \Hubleto\Erp\RecordManager
{
  public $table = 'logs_requests';

  /**
   * User who made the request.
   *
   * @return BelongsTo<User, covariant RequestLog>
   */
  public function USER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_user', 'id');
  }

  /**
   * Logged requests cannot be deleted.
   *
   * @param int|string $id
   *
   * @return int
   */
  public function recordDelete(int|string $id): int
  {
    return 0;
  }
}
