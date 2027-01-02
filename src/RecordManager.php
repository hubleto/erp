<?php

namespace Hubleto\Erp;


use Hubleto\App\Community\Auth\Models\User;

class RecordManager extends \Hubleto\Framework\RecordManager
{

  // False only while prepareReadQueryOfAllUsers() runs. A flag, not a parameter, so the apps'
  // prepareReadQuery() overrides need no change: they call the parent, which reads the flag.
  protected bool $filterByActiveUser = true;

  // False only while prepareReadQueryOfAllCompanies() runs.
  protected bool $filterByActiveCompany = true;

  /**
   * Same as prepareReadQuery(), but the records are not limited to the active company of the user.
   * Only for system tasks which must see data of all companies, never for data shown to users.
   */
  public function prepareReadQueryOfAllCompanies(mixed $query = null, int $level = 0, array|null $includeRelations = null): mixed
  {
    $this->filterByActiveCompany = false;
    try {
      $query = $this->prepareReadQuery($query, $level, $includeRelations);
    } finally {
      $this->filterByActiveCompany = true;
    }
    return $query;
  }

  /**
   * Limits the query to records of the active company of the signed-in user:
   * by the column id_company, or by the parent record given in the model's $companyThroughRelation.
   * Without a signed-in user (CLI, cron), nothing is limited.
   *
   * @param mixed $query
   *
   * @return mixed
   */
  public function addCompanyScopeToQuery(mixed $query): mixed
  {
    if (!$this->filterByActiveCompany) return $query;

    $hubleto = \Hubleto\Framework\Loader::getGlobalApp();

    /** @var \Hubleto\Erp\Services\CompanyContext $companyContext */
    $companyContext = $hubleto->getService(\Hubleto\Erp\Services\CompanyContext::class);
    if (!$companyContext->isUserSignedIn()) return $query;

    $allowShared = (bool) ($this->model->allowSharedCompanyRecords ?? true);

    if ($this->model->hasColumn('id_company')) {
      return $companyContext->scopeQuery($query, $this->table, $allowShared);
    }

    $throughRelation = $this->model->companyThroughRelation ?? null;
    if (!empty($throughRelation)) {
      // the parent is scoped by its own rules (its id_company or, recursively, its own parent)
      $parentModelClass = (string) ($this->model->relations[$throughRelation][1] ?? '');
      $parentModel = $parentModelClass == '' ? null : $hubleto->getModel($parentModelClass);
      if (!$parentModel || !($parentModel->record instanceof self)) return $query;

      $scopeParent = function ($q) use ($parentModel) {
        $parentModel->record->addCompanyScopeToQuery($q);
      };

      if ($allowShared) {
        // records without a parent are shared
        return $query->where(function ($q) use ($throughRelation, $scopeParent) {
          $q->whereHas($throughRelation, $scopeParent)->orWhereDoesntHave($throughRelation);
        });
      } else {
        return $query->whereHas($throughRelation, $scopeParent);
      }
    }

    return $query;
  }

  /**
   * Lookups offer only records of the active company (see addCompanyScopeToQuery()).
   *
   * @param string $search
   *
   * @return mixed
   */
  public function prepareLookupQuery(string $search): mixed
  {
    return $this->addCompanyScopeToQuery(parent::prepareLookupQuery($search));
  }

  /**
   * Same as prepareReadQuery(), but the records are not limited to the ones the active user owns or manages.
   * For places where a setting permits a user to see records of other users, e.g. calendars of other users.
   */
  public function prepareReadQueryOfAllUsers(mixed $query = null, int $level = 0, array|null $includeRelations = null): mixed
  {
    $this->filterByActiveUser = false;
    try {
      $query = $this->prepareReadQuery($query, $level, $includeRelations);
    } finally {
      $this->filterByActiveUser = true;
    }
    return $query;
  }

  // Managers and chief officers read only the records they own, manage, or that belong to their team.
  protected function isActiveUserLimitedToOwnManagedAndTeamRecords(): bool
  {
    $userType = \Hubleto\Framework\Loader::getGlobalApp()->authProvider()->getUserType();
    return $userType == User::TYPE_MANAGER || $userType == User::TYPE_CHIEF_OFFICER;
  }

  // Employees and assistants read only the records they own.
  protected function isActiveUserLimitedToOwnRecords(): bool
  {
    $userType = \Hubleto\Framework\Loader::getGlobalApp()->authProvider()->getUserType();
    return $userType == User::TYPE_EMPLOYEE || $userType == User::TYPE_ASSISTANT;
  }

  // Records whose JSON list of user ids (e.g. attendees, passengers, watchers) contains the user.
  // The ids may be stored as numbers or as strings ([8] or ["8"]).
  public function whereUserIdListContains(mixed $query, string $column, int $idUser): mixed
  {
    $userIdsJson = "coalesce(nullif({$this->table}.{$column}, ''), '[]')";
    return $query->where(function ($recordsOfUser) use ($userIdsJson, $idUser) {
      $recordsOfUser->whereRaw("JSON_CONTAINS({$userIdsJson}, ?)", [(string) $idUser]);
      $recordsOfUser->orWhereRaw("JSON_CONTAINS({$userIdsJson}, ?)", [json_encode((string) $idUser)]);
    });
  }

  /**
   * Limits the query to records which the active user may read according to the user type: the owned ones, or also
   * the managed ones and those of the user's teams, and the records shared with the user.
   * Override this method in a record manager which has its own rule. Do not call it directly, use addReadScopeToQuery():
   * it skips this method when the records are not limited to the active user (see prepareReadQueryOfAllUsers()).
   *
   * @param mixed $query
   *
   * @return mixed
   */
  public function addActiveUserScopeToQuery(mixed $query): mixed
  {
    $hubleto = \Hubleto\Framework\Loader::getGlobalApp();

    $hasIdOwner = $this->model->hasColumn('id_owner');
    $hasIdManager = $this->model->hasColumn('id_manager');
    $hasIdTeam = $this->model->hasColumn('id_team');
    $hasSharedWith = $this->model->hasColumn('shared_with');

    $authProvider = $hubleto->authProvider();

    $idUser = $authProvider->getUserId();

    $user = $authProvider->getUser();
    $userTeams = [];
    foreach ($user['TEAMS'] ?? [] as $team) {
      $userTeams[] = $team['id'] ?? 0;
    }

    if ($this->isActiveUserLimitedToOwnManagedAndTeamRecords()) {
      if ($hasIdOwner && $hasIdManager && $hasIdTeam) {
        $query = $query->where(function ($q) use ($idUser, $userTeams) {
          $q
            ->where($this->table . '.id_owner', $idUser)
            ->orWhere($this->table . '.id_manager', $idUser)
            ->orWhereIn($this->table . '.id_team', $userTeams)
          ;
        });
      } elseif ($hasIdOwner && $hasIdManager) {
        $query = $query->where(function ($q) use ($idUser, $hasSharedWith) {
          $q
            ->where($this->table . '.id_owner', $idUser)
            ->orWhere($this->table . '.id_manager', $idUser)
          ;
          if ($hasSharedWith) {
            $q->orWhereRaw("JSON_CONTAINS_PATH({$this->table}.shared_with, 'one', '$.\"{$idUser}\"')");
          }
        });
      } elseif ($hasIdOwner) {
        $query = $query->where(function($q) use ($idUser, $hasSharedWith) {
          $q->where($this->table . '.id_owner', $idUser);
          if ($hasSharedWith) {
            $q->orWhereRaw("JSON_CONTAINS_PATH({$this->table}.shared_with, 'one', '$.\"{$idUser}\"')");
          }
        });
      } elseif ($hasIdManager) {
        $query = $query->where(function($q) use ($idUser, $hasSharedWith) {
          $q->where($this->table . '.id_manager', $idUser);
          if ($hasSharedWith) {
            $q->orWhereRaw("JSON_CONTAINS_PATH({$this->table}.shared_with, 'one', '$.\"{$idUser}\"')");
          }
        });
      } elseif ($hasIdTeam) {
        $query = $query->where(function($q) use ($idUser, $userTeams, $hasSharedWith) {
          $q->whereIn($this->table . '.id_team', $userTeams);
          if ($hasSharedWith) {
            $q->orWhereRaw("JSON_CONTAINS_PATH({$this->table}.shared_with, 'one', '$.\"{$idUser}\"')");
          }
        });
      }
    } elseif ($this->isActiveUserLimitedToOwnRecords() && $hasIdOwner) {
      $query = $query->where(function($q) use ($idUser, $hasSharedWith) {
        $q->where($this->table . '.id_owner', $idUser);
        if ($hasSharedWith) {
          $q->orWhereRaw("JSON_CONTAINS_PATH({$this->table}.shared_with, 'one', '$.\"{$idUser}\"')");
        }
      });
    }

    return $query;
  }

  /**
   * Limits the query to records whose parent the active user may read. The parent is given
   * in the model's $readableThroughRelation, see its description in \Hubleto\Erp\Model.
   *
   * @param mixed $query
   *
   * @return mixed
   */
  public function addReadableThroughRelationScopeToQuery(mixed $query): mixed
  {
    $relationName = $this->model->readableThroughRelation ?? null;
    if (empty($relationName)) return $query;

    // A mistake in the name must not make all records readable.
    $relation = $this->model->relations[$relationName] ?? null;
    if ($relation === null || $relation[0] !== \Hubleto\Erp\Model::BELONGS_TO) {
      throw new \Hubleto\Framework\Exceptions\GeneralException(
        get_class($this->model) . ": readableThroughRelation '{$relationName}' is not a BELONGS_TO relation of the model."
      );
    }

    $parentModel = \Hubleto\Framework\Loader::getGlobalApp()->getModel($relation[1]);

    return $parentModel->whereReadableByActiveUser($query, $this->table . '.' . $relation[2]);
  }

  /**
   * Limits the query to records which the active user may read: by the active company, by the user type
   * and by the parent record (see \Hubleto\Erp\Model::$readableThroughRelation).
   * Used by prepareReadQuery() and by Model::whereReadableByActiveUser().
   *
   * @param mixed $query
   *
   * @return mixed
   */
  public function addReadScopeToQuery(mixed $query): mixed
  {
    $query = $this->addCompanyScopeToQuery($query);

    if ($this->filterByActiveUser) {
      $query = $this->addActiveUserScopeToQuery($query);
      $query = $this->addReadableThroughRelationScopeToQuery($query);
    }

    return $query;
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
    $hubleto = \Hubleto\Framework\Loader::getGlobalApp();

    $query = parent::prepareReadQuery($query, $level, $includeRelations);

    $query = $this->addReadScopeToQuery($query);

    // junctions

    $junctionModel = $hubleto->router()->urlParamAsString('junctionModel');
    $junctionSourceColumn = $hubleto->router()->urlParamAsString('junctionSourceColumn');
    $junctionDestinationColumn = $hubleto->router()->urlParamAsString('junctionDestinationColumn');
    $junctionSourceRecordId = $hubleto->router()->urlParamAsInteger('junctionSourceRecordId');

    if (!empty($junctionModel) && !empty($junctionSourceColumn) && $junctionSourceRecordId > 0) {
      $junctionModelObj = $hubleto->getModel($junctionModel);
      $junctionColumns = $junctionModelObj->getColumns();

      // The junction comes from the request: only lookup columns of a readable model are accepted,
      // otherwise values of any column of any model could be guessed.
      if (
        !$junctionModelObj->isReadableByActiveUser()
        || !(($junctionColumns[$junctionSourceColumn] ?? null) instanceof \Hubleto\Framework\Db\Column\Lookup)
        || !(($junctionColumns[$junctionDestinationColumn] ?? null) instanceof \Hubleto\Framework\Db\Column\Lookup)
      ) {
        $query = $query->whereRaw('1 = 0');
      } else {
        $destinationIds = $junctionModelObj->record
          ->where($junctionSourceColumn, $junctionSourceRecordId)
          ->pluck($junctionDestinationColumn)
          ->toArray()
        ;
        $query = $query->whereIn($this->table . '.id', $destinationIds);
      }
    }

    return $query;
  }
}
