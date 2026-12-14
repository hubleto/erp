<?php

namespace Hubleto\App\Community\Settings\Models\RecordManagers;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Company extends \Hubleto\Erp\RecordManager
{
  public $table = 'companies';

  /**
   * Name of the country, appended to every loaded company as `country`. Keeps templates and components
   * printing `COMPANY.country` working after the free-text column was replaced by id_country.
   *
   * @var array
   */
  protected $appends = ['country'];

  /**
   * Country of the company.
   *
   * @return BelongsTo<Country, covariant Company>
   */
  public function COUNTRY(): BelongsTo
  {
    return $this->belongsTo(Country::class, 'id_country', 'id');
  }

  /**
   * Accessor of the appended attribute `country`: name of the country of the company.
   *
   * @return string
   */
  public function getCountryAttribute(): string
  {
    return (string) ($this->COUNTRY?->name ?? '');
  }
}
