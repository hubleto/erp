<?php

namespace Hubleto\App\Community\Settings\Models\RecordManagers;


use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends \Hubleto\Erp\RecordManager
{
  public $table = 'teams';

  /** @return BelongsTo<User, covariant User> */
  public function MANAGER(): BelongsTo
  {
    return $this->belongsTo(\Hubleto\Framework\Models\RecordManagers\User::class, 'id_manager', 'id');
  }

  /** @return HasMany<TeamMember, covariant TeamMember> */
  public function MEMBERS(): HasMany
  {
    return $this->hasMany(TeamMember::class, 'id_team', 'id');
  }

  /** @return BelongsTo<User, covariant Customer> */
  public function COMPANY(): BelongsTo
  {
    return $this->belongsTo(Company::class, 'id_company', 'id');
  }

  public function prepareReadQuery(mixed $query = null, int $level = 0, array|null $includeRelations = null): mixed
  {
    $query = parent::prepareReadQuery($query, $level, $includeRelations);
    $query = $query->with('MEMBERS.MEMBER');
    return $query;
  }

}
