<?php

namespace Hubleto\App\Community\Api\Services;

use Hubleto\App\Community\Api\Models\RecordManagers\Key as KeyRecord;
use Hubleto\Framework\Exceptions\GeneralException;

/**
 * Runs code on behalf of the user of an API key (column `id_on_behalf_of_user`).
 * Uses AuthProvider::startActAs() / stopActAs(): permissions, record permissions and audit logs
 * are evaluated for that user, and models flagged with `$readonlyWhileUserActingIsActive` are read-only.
 */
class OnBehalfOfUser extends \Hubleto\Erp\Core
{

  /**
   * Runs the callback on behalf of the user of the API key. The acting is always stopped, also when the callback fails.
   *
   * @param KeyRecord $key Validated API key.
   * @param callable $callback Code to run on behalf of the user.
   *
   * @throws GeneralException With code 403 if the key has no user, or the user can not be acted as (inactive, administrator, ...).
   *
   * @return mixed Return value of the callback.
   */
  public function run(KeyRecord $key, callable $callback): mixed
  {
    $idUser = (int) ($key->id_on_behalf_of_user ?? 0);
    if ($idUser <= 0) {
      throw new GeneralException('The API key has no user on behalf of whom the calls run.', 403);
    }

    $authProvider = $this->authProvider();

    try {
      $authProvider->startActAs($idUser, 'api-key:' . $key->id);
    } catch (\Throwable $e) {
      $this->logger()->warning('Api call: can not act on behalf of user #' . $idUser . ' (api-key:' . $key->id . '): ' . $e->getMessage());
      throw new GeneralException('Invalid on-behalf-of user.', 403);
    }

    try {
      return $callback();
    } finally {
      $authProvider->stopActAs();
    }
  }

}
