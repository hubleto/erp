<?php

namespace Hubleto\Erp;


use Hubleto\App\Community\Auth\Models\User;

class RecordManager extends \Hubleto\Framework\RecordManager
{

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

    $query = $this->applyOwnershipFilter($query);

    // junctions

    $junctionModel = $hubleto->router()->urlParamAsString('junctionModel');
    $junctionSourceColumn = $hubleto->router()->urlParamAsString('junctionSourceColumn');
    $junctionDestinationColumn = $hubleto->router()->urlParamAsString('junctionDestinationColumn');
    $junctionSourceRecordId = $hubleto->router()->urlParamAsInteger('junctionSourceRecordId');

    if (!empty($junctionModel) && !empty($junctionSourceColumn) && $junctionSourceRecordId > 0) {
      $junctionModelObj = $hubleto->getModel($junctionModel);
      if ($junctionModelObj) {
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

  /**
   * Limits the read query to the records the active user may read.
   *
   * If the user (or the user's role) defines permissions.recordsRead, the query follows it:
   * 'all' (no limit), 'owned', 'owned-and-managed' or 'owned-managed-and-team'. This keeps
   * the list of records in line with Model::getPermissions(). Otherwise the default rules
   * by the type of the user apply.
   *
   * Record managers may override this method, e.g. to share records within a company.
   */
  public function applyOwnershipFilter(mixed $query): mixed
  {
    $hubleto = \Hubleto\Framework\Loader::getGlobalApp();
    $authProvider = $hubleto->getService(\Hubleto\Framework\AuthProvider::class);

    // no signed-in user (e.g. cron or CLI): no limit
    if ((int) $authProvider->getUserId() <= 0) return $query;

    if (method_exists($authProvider, 'hasExplicitRecordsReadPermission') && $authProvider->hasExplicitRecordsReadPermission()) {
      $scope = (string) ($authProvider->getUserPermissions()['recordsRead'] ?? 'all');
      return $this->applyRecordsReadScope($query, $scope);
    }

    $hasIdOwner = $this->model->hasColumn('id_owner');
    $hasIdManager = $this->model->hasColumn('id_manager');
    $hasIdTeam = $this->model->hasColumn('id_team');
    $hasSharedWith = $this->model->hasColumn('shared_with');

    $idUser = $authProvider->getUserId();

    $user = $authProvider->getUser();
    $userTeams = [];
    foreach ($user['TEAMS'] ?? [] as $team) {
      $userTeams[] = $team['id'] ?? 0;
    }

    if (
      $authProvider->getUserType() == User::TYPE_MANAGER
      || $authProvider->getUserType() == User::TYPE_CHIEF_OFFICER
    ) {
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
        $query = $query->where(function($q) use ($idUser, $hasSharedWith) {
          $q->where($this->table . '.id_team', $idUser);
          if ($hasSharedWith) {
            $q->orWhereRaw("JSON_CONTAINS_PATH({$this->table}.shared_with, 'one', '$.\"{$idUser}\"')");
          }
        });
      }
    } elseif (
      ($authProvider->getUserType() == User::TYPE_EMPLOYEE || $authProvider->getUserType() == User::TYPE_ASSISTANT)
      && $hasIdOwner
    ) {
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
   * Limits the read query by the value of permissions.recordsRead.
   */
  public function applyRecordsReadScope(mixed $query, string $scope): mixed
  {
    if ($scope == 'all') return $query;

    $hubleto = \Hubleto\Framework\Loader::getGlobalApp();
    $authProvider = $hubleto->getService(\Hubleto\Framework\AuthProvider::class);
    $idUser = (int) $authProvider->getUserId();

    $hasIdOwner = $this->model->hasColumn('id_owner');
    $hasIdManager = $this->model->hasColumn('id_manager');
    $hasIdTeam = $this->model->hasColumn('id_team');
    $hasSharedWith = $this->model->hasColumn('shared_with');

    $known = ['owned', 'owned-and-managed', 'owned-managed-and-team'];
    if (!in_array($scope, $known, true)) {
      // unknown value: no records (same as Model::getPermissions())
      return $query->whereRaw('1 = 0');
    }

    // models without ownership columns are not limited here (Model::getPermissions() treats
    // the missing columns as fulfilled); record managers may limit them on their own
    if (!$hasIdOwner && !$hasIdManager && !($hasIdTeam && $scope == 'owned-managed-and-team')) return $query;

    $userTeams = [];
    if ($scope == 'owned-managed-and-team') {
      foreach ($authProvider->getUser()['TEAMS'] ?? [] as $team) $userTeams[] = $team['id'] ?? 0;
    }

    return $query->where(function ($q) use ($scope, $idUser, $userTeams, $hasIdOwner, $hasIdManager, $hasIdTeam, $hasSharedWith) {
      $q->whereRaw('1 = 0');
      if ($hasIdOwner) $q->orWhere($this->table . '.id_owner', $idUser);
      if ($hasIdManager && $scope != 'owned') $q->orWhere($this->table . '.id_manager', $idUser);
      if ($hasIdTeam && $scope == 'owned-managed-and-team' && count($userTeams) > 0) $q->orWhereIn($this->table . '.id_team', $userTeams);
      if ($hasSharedWith) $q->orWhereRaw("JSON_CONTAINS_PATH({$this->table}.shared_with, 'one', '$.\"{$idUser}\"')");
    });
  }
}
