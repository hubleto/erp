<?php

namespace Hubleto\App\Community\Settings\Models;

use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\App\Community\Auth\Models\User;

/**
 * Companies a user can access (switch to as the active company, see Hubleto\Erp\Services\CompanyContext::hasAccessToCompany()).
 * Administrators can access all companies, without records here. Managed by administrators in the user form (Settings > Users).
 */
class UserHasCompany extends \Hubleto\Erp\Model
{
  public string $table = 'user_has_companies';
  public bool $readonlyWhileUserActingIsActive = true;
  public string $recordManagerClass = RecordManagers\UserHasCompany::class;

  public array $relations = [
    'USER' => [ self::BELONGS_TO, User::class, 'id_user', 'id' ],
    'COMPANY' => [ self::BELONGS_TO, Company::class, 'id_company', 'id' ],
  ];

  /**
   * Describes the columns: the user and the company the user can access.
   *
   * @return array
   */
  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'id_user' => (new Lookup($this, $this->translate('User'), User::class))->setReactComponent('InputUserSelect')->setRequired(),
      'id_company' => (new Lookup($this, $this->translate('Company'), Company::class))->setRequired(),
    ]);
  }

  /**
   * Only administrators can read and manage access of users to companies.
   *
   * @param array $record
   *
   * @return array
   */
  public function getPermissions(array $record): array
  {
    if (!$this->permissionsManager()->isActiveUserAdministrator()) return [false, false, false, false];
    return parent::getPermissions($record);
  }

}
