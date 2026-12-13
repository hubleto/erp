<?php

namespace Hubleto\App\Community\Automat\Models\RecordManagers;

use Hubleto\App\Community\Auth\Models\RecordManagers\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Log extends \Hubleto\Erp\RecordManager
{
  public $table = 'automats_logs';

  /** @return BelongsTo<Automat, covariant Log> */
  public function AUTOMAT(): BelongsTo
  {
    return $this->belongsTo(Automat::class, 'id_automat', 'id');
  }

  /** @return BelongsTo<User, covariant Log> */
  public function USER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_user', 'id');
  }

  public function prepareReadQuery(mixed $query = null, int $level = 0, array|null $includeRelations = null): mixed
  {
    $query = parent::prepareReadQuery($query, $level, $includeRelations);

    // log of one automat (nested table in the automat form)
    $idAutomat = \Hubleto\Erp\Loader::getGlobalApp()->router()->urlParamAsInteger('idAutomat');
    if ($level == 0 && $idAutomat > 0) $query = $query->where($this->table . '.id_automat', $idAutomat);

    return $query;
  }
}
