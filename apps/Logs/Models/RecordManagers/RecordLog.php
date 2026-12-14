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

  /**
   * Filters by URL params:
   *   - modelPrefix: logs of models whose class starts with the prefix (e.g. all models of one app),
   *   - logModel and logRecordId: history of one record.
   *
   * @param mixed $query
   *
   * @return mixed
   */
  public function addUrlFiltersToQuery(mixed $query): mixed
  {
    $query = parent::addUrlFiltersToQuery($query);

    $router = \Hubleto\Erp\Loader::getGlobalApp()->router();

    $modelPrefix = trim(str_replace('/', '\\', $router->urlParamAsString('modelPrefix')), '\\');
    if ($modelPrefix != '') {
      $likePattern = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $modelPrefix . '\\') . '%';
      $query = $query->where($this->table . '.model', 'like', $likePattern);
    }

    $logModel = trim(str_replace('/', '\\', $router->urlParamAsString('logModel')), '\\');
    if ($logModel != '') {
      $query = $query->where($this->table . '.model', $logModel);
      $logRecordId = $router->urlParamAsInteger('logRecordId');
      if ($logRecordId > 0) $query = $query->where($this->table . '.record_id', $logRecordId);
    }

    return $query;
  }
}
