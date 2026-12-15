<?php

namespace Hubleto\App\Community\Api\Models\RecordManagers;

use Hubleto\App\Community\Auth\Models\RecordManagers\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Key extends \Hubleto\Erp\RecordManager
{
  public $table = 'api_keys';

  /** @return HasMany<RolePermiPermissionssion, covariant UserRole> */
  public function PERMISSIONS(): HasMany {
    return $this->hasMany(Permission::class, 'id_key', 'id' );
  }

  /** @return BelongsTo<User, covariant Key> */
  public function ON_BEHALF_OF_USER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_on_behalf_of_user', 'id');
  }

}
