<?php declare(strict_types=1);

namespace Hubleto\Erp\Services;

/**
 * Company of the signed-in user and scoping of queries to it (multi-company installations).
 *
 * Records with the column id_company belong to a company. A user works in one company at a time
 * (the active company, users.id_active_company) and sees only records of that company.
 * A user can switch only to companies they have access to (Settings\Models\UserHasCompany, see hasAccessToCompany()).
 * Administrators have access to all companies.
 * Without a signed-in user (CLI, cron) nothing is scoped: services must take the company from the data
 * (e.g. from a ledger), never from this service.
 *
 * Usage:
 *   /** @var \Hubleto\Erp\Services\CompanyContext $companyContext *\/
 *   $companyContext = $this->getService(\Hubleto\Erp\Services\CompanyContext::class);
 *   $query = $companyContext->scopeQuery($query, 'accounting_ledgers');
 */
class CompanyContext extends \Hubleto\Erp\Core
{

  /**
   * True if a user is signed in (company scoping applies only then).
   *
   * @return bool
   */
  public function isUserSignedIn(): bool
  {
    return $this->authProvider()->getUserId() > 0;
  }

  /**
   * Id of the active company of the signed-in user, 0 if there is none.
   *
   * @return int
   */
  public function getActiveCompanyId(): int
  {
    if (!$this->isUserSignedIn()) return 0;
    return (int) ($this->authProvider()->getUser()['id_active_company'] ?? 0);
  }

  /**
   * Ids of companies whose records the signed-in user may read. Currently only the active company:
   * a user switches the active company to work with another one.
   *
   * @return array<int>
   */
  public function getUserCompanyIds(): array
  {
    $idCompany = $this->getActiveCompanyId();
    return $idCompany > 0 ? [$idCompany] : [];
  }

  /**
   * True if the company is readable by the signed-in user. Always true without a signed-in user.
   *
   * @param int $idCompany
   *
   * @return bool
   */
  public function canAccessCompany(int $idCompany): bool
  {
    if (!$this->isUserSignedIn()) return true;
    return $idCompany > 0 && in_array($idCompany, $this->getUserCompanyIds());
  }

  /**
   * Limits a query to records of the user's companies. Does nothing without a signed-in user.
   *
   * @param mixed $query Eloquent query.
   * @param string $table Table (or alias) holding the company column.
   * @param bool $allowShared Also return records without a company (id_company is NULL), i.e. shared by all companies.
   * @param string $column Name of the company column.
   *
   * @return mixed
   */
  public function scopeQuery(mixed $query, string $table, bool $allowShared = false, string $column = 'id_company'): mixed
  {
    if (!$this->isUserSignedIn()) return $query;

    $companyIds = $this->getUserCompanyIds();

    return $query->where(function ($q) use ($table, $column, $companyIds, $allowShared) {
      if (count($companyIds) > 0) $q->whereIn($table . '.' . $column, $companyIds);
      else $q->whereRaw('1 = 0');

      if ($allowShared) $q->orWhereNull($table . '.' . $column);
    });
  }

  /**
   * True if the user is an administrator (has access to all companies).
   *
   * @param array $userProfile User profile, see AuthProvider::normalizeUserProfile().
   *
   * @return bool
   */
  public function isAdministrator(array $userProfile): bool
  {
    $roles = array_map(fn($role) => (int) (is_array($role) ? ($role['id'] ?? 0) : $role), (array) ($userProfile['ROLES'] ?? []));
    return $this->permissionsManager()->isAdministrator($roles, (int) ($userProfile['type'] ?? 0));
  }

  /**
   * True if the user has access to the company, i.e. can make it the active company: administrators have access
   * to all companies, other users to the companies assigned in Settings > Users (Settings\Models\UserHasCompany).
   * Does not check that the company exists.
   *
   * @param array $userProfile User profile, see AuthProvider::normalizeUserProfile() (uses COMPANIES, ROLES and type).
   * @param int $idCompany
   *
   * @return bool
   */
  public function hasAccessToCompany(array $userProfile, int $idCompany): bool
  {
    if ($idCompany <= 0) return false;
    if ($this->isAdministrator($userProfile)) return true;
    return in_array($idCompany, array_map('intval', (array) ($userProfile['COMPANIES'] ?? [])), true);
  }

  /**
   * Companies the user has access to (see hasAccessToCompany()), ordered by id.
   *
   * @param array $userProfile User profile, see AuthProvider::normalizeUserProfile().
   *
   * @return mixed Eloquent collection of companies.
   */
  public function getAccessibleCompanies(array $userProfile): mixed
  {
    /** @var \Hubleto\App\Community\Settings\Models\Company */
    $mCompany = $this->getModel(\Hubleto\App\Community\Settings\Models\Company::class);

    $query = $mCompany->record->orderBy('id');
    if (!$this->isAdministrator($userProfile)) {
      $query = $query->whereIn('id', array_map('intval', (array) ($userProfile['COMPANIES'] ?? [])));
    }

    return $query->get();
  }

  /**
   * Throws an exception if the company is not accessible by the signed-in user.
   *
   * @param int $idCompany
   *
   * @throws \Exception
   *
   * @return void
   */
  public function assertCanAccessCompany(int $idCompany): void
  {
    if (!$this->canAccessCompany($idCompany)) {
      throw new \Exception($this->translate('You cannot work with records of this company. Switch the active company first.'));
    }
  }

}
