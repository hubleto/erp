<?php

namespace Hubleto\App\Community\Auth\Models\RecordManagers;


use Hubleto\App\Community\Settings\Models\RecordManagers\Company;
use Hubleto\App\Community\Settings\Models\RecordManagers\Team;
use Hubleto\App\Community\Settings\Models\RecordManagers\UserHasCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends \Hubleto\Erp\RecordManager
{
  public static $snakeAttributes = false;

  /**
   * @var string
   */
  public $table = 'users';

  protected $hidden = [
    'password',
    'last_access_time',
    'last_access_ip',
    'last_login_time',
    'last_login_ip',
  ];

  /** @return BelongsTo<Company, covariant User> */
  public function ACTIVE_COMPANY(): BelongsTo
  {
    return $this->belongsTo(Company::class, 'id_active_company', 'id');
  }

  /** @return HasMany<UserHasCompany, covariant User> */
  public function COMPANIES(): HasMany
  {
    return $this->hasMany(UserHasCompany::class, 'id_user', 'id');
  }

  /** @return BelongsToMany<UserRole, covariant User> */
  public function ROLES(): BelongsToMany
  {
    return $this->belongsToMany(
      UserRole::class,
      'user_has_roles',
      'id_user',
      'id_role'
    );
  }

  /** @return BelongsToMany<UserRole, covariant User> */
  public function TEAMS(): BelongsToMany
  {
    return $this->belongsToMany(
      Team::class,
      'teams_members',
      'id_member',
      'id_team'
    );
  }

  /**
   * [Description for prepareReadQuery]
   *
   * @param mixed|null $query
   * @param int $level
   * @param array|null|null $includeRelations
   * 
   * @return mixed
   * 
   */
  public function prepareReadQuery(mixed $query = null, int $level = 0, array|null $includeRelations = null): mixed
  {
    $query = parent::prepareReadQuery($query, $level, $includeRelations);
    $query = $query->with('ROLES')->with('TEAMS')->with('ACTIVE_COMPANY')->with('COMPANIES');
    return $query;
  }

  /**
   * Applies the table filters of the user list (see Models\User::describeTable()): active / not active users,
   * user types, explicit access to companies (Settings\Models\UserHasCompany) and roles.
   *
   * @param mixed $query
   *
   * @return mixed
   */
  public function addUrlFiltersToQuery(mixed $query): mixed
  {
    $query = parent::addUrlFiltersToQuery($query);

    $hubleto = \Hubleto\Erp\Loader::getGlobalApp();
    $filters = $hubleto->router()->urlParamAsArray("filters");

    $fUserActive = (int) ($filters['fUserActive'] ?? 0);
    if ($fUserActive == 1) {
      $query = $query->where('users.is_active', '<>', 0);
    } else if ($fUserActive == 2) {
      $query = $query->where(fn($q) => $q->where('users.is_active', 0)->orWhereNull('users.is_active'));
    }

    $fUserType = (array) ($filters['fUserType'] ?? []);
    if (count($fUserType) > 0) {
      $query = $query->whereIn('users.type', $fUserType);
    }

    $fUserCompany = (array) ($filters['fUserCompany'] ?? []);
    if (count($fUserCompany) > 0) {
      $query = $query->whereHas('COMPANIES', fn($q) => $q->whereIn('user_has_companies.id_company', $fUserCompany));
    }

    $fUserRole = (array) ($filters['fUserRole'] ?? []);
    if (count($fUserRole) > 0) {
      $query = $query->whereHas('ROLES', fn($q) => $q->whereIn('user_roles.id', $fUserRole));
    }

    return $query;
  }

  /**
   * [Description for prepareLookupQuery]
   *
   * @param string $search
   * 
   * @return mixed
   * 
   */
  public function prepareLookupQuery(string $search): mixed
  {
    $hubleto = \Hubleto\Erp\Loader::getGlobalApp();
    $idUser = $hubleto->authProvider()->getUserId();

    $query = $this;

    if (!empty($search)) {
      $query->where(function ($q) use ($search) {
        foreach ($this->model->columnNames() as $columnName) {
          $q->orWhere($this->model->table . '.' . $columnName, 'LIKE', '%' . $search . '%');
        }
      });
    }

    $query = $query->selectRaw('
      ' . $this->table . '.id,
      concat(
        ifnull(' . $this->table . '.nick, ' . $this->table . '.email)
      ) as _LOOKUP,
      concat("rounded inline-block px-1 ", if(' . $this->table . '.id = ' . $idUser .  ', "border border-lime-300 bg-lime-50 text-lime-800 dark:bg-primary dark:border-none dark:text-white", "border border-slate-100 bg-slate-50 dark:bg-transparent dark:text-white text-slate-800")) as _LOOKUP_CLASS,
      "" as _LOOKUP_COLOR
    ');

    return $query;
  }
}
