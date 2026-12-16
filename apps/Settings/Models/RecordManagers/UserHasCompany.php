<?php

namespace Hubleto\App\Community\Settings\Models\RecordManagers;

use Hubleto\App\Community\Auth\Models\RecordManagers\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserHasCompany extends \Hubleto\Erp\RecordManager
{
  public $table = 'user_has_companies';

  /** @return BelongsTo<User, covariant UserHasCompany> */
  public function USER(): BelongsTo
  {
    return $this->belongsTo(User::class, 'id_user', 'id');
  }

  /** @return BelongsTo<Company, covariant UserHasCompany> */
  public function COMPANY(): BelongsTo
  {
    return $this->belongsTo(Company::class, 'id_company', 'id');
  }

}
