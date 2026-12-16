<?php

namespace Hubleto\App\Community\Api\Services;

use Hubleto\App\Community\Api\Models\RecordManagers\Key as KeyRecord;
use Hubleto\App\Community\Settings\Models\Company;
use Hubleto\Erp\Services\CompanyContext;
use Hubleto\Framework\Exceptions\GeneralException;

/**
 * Runs code on behalf of the user of an API key (column `id_on_behalf_of_user`), in the company of the key
 * (column `id_on_behalf_of_company`). The user must have access to the company (Settings\Models\UserHasCompany).
 * Uses AuthProvider::startActAs() / stopActAs(): permissions, record permissions and audit logs
 * are evaluated for that user, and models flagged with `$readonlyWhileUserActingIsActive` are read-only.
 * The company of the key replaces the user's active company for the time of the call: records are read
 * and created in this company, and the user's apps and permissions configured for this company apply.
 */
class OnBehalfOf extends \Hubleto\Erp\Core
{

  /**
   * Runs the callback on behalf of the user of the API key, in the company of the key.
   * The acting is always stopped, also when the callback fails.
   *
   * @param KeyRecord $key Validated API key.
   * @param callable $callback Code to run on behalf of the user.
   *
   * @throws GeneralException With code 403 if the key has no user or company, the user can not be acted as
   *   (inactive, administrator, ...), the company does not exist, or the user has no access to it.
   *
   * @return mixed Return value of the callback.
   */
  public function run(KeyRecord $key, callable $callback): mixed
  {
    $idUser = (int) ($key->id_on_behalf_of_user ?? 0);
    if ($idUser <= 0) {
      throw new GeneralException('The API key has no user on behalf of whom the calls run.', 403);
    }

    $idCompany = (int) ($key->id_on_behalf_of_company ?? 0);
    if ($idCompany <= 0) {
      throw new GeneralException('The API key has no company on behalf of which the calls run.', 403);
    }

    $company = $this->loadCompany($idCompany);
    if ($company === null) {
      $this->logger()->warning('Api call: company #' . $idCompany . ' of api-key:' . $key->id . ' does not exist.');
      throw new GeneralException('Invalid on-behalf-of company.', 403);
    }

    $authProvider = $this->authProvider();

    try {
      $authProvider->startActAs($idUser, 'api-key:' . $key->id, [
        'id_active_company' => $idCompany,
        'ACTIVE_COMPANY' => $company,
      ]);
    } catch (\Throwable $e) {
      $this->logger()->warning('Api call: can not act on behalf of user #' . $idUser . ' (api-key:' . $key->id . '): ' . $e->getMessage());
      throw new GeneralException('Invalid on-behalf-of user.', 403);
    }

    try {
      /** @var CompanyContext */
      $companyContext = $this->getService(CompanyContext::class);
      if (!$companyContext->hasAccessToCompany($authProvider->getUser(), $idCompany)) {
        $this->logger()->warning('Api call: user #' . $idUser . ' has no access to company #' . $idCompany . ' (api-key:' . $key->id . ').');
        throw new GeneralException('Invalid on-behalf-of company.', 403);
      }

      return $callback();
    } finally {
      $authProvider->stopActAs();
    }
  }

  /**
   * Loads the company on behalf of which the API calls run.
   *
   * @param int $idCompany
   *
   * @return array|null The company, or NULL if it does not exist.
   */
  public function loadCompany(int $idCompany): ?array
  {
    if ($idCompany <= 0) return null;

    /** @var Company */
    $mCompany = $this->getModel(Company::class);
    $company = $mCompany->record->where('id', $idCompany)->first();

    return $company ? $company->toArray() : null;
  }

}
