<?php

namespace Hubleto\App\Community\Settings\Models\RecordManagers;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Country extends \Hubleto\Erp\RecordManager
{
  public $table = 'countries';

  /**
   * Default currency of the country.
   *
   * @return BelongsTo<Currency, covariant Country>
   */
  public function CURRENCY(): BelongsTo
  {
    return $this->belongsTo(Currency::class, 'id_currency', 'id');
  }

  /**
   * Adds filters of the table of countries (active, EU member states).
   *
   * @param mixed $query
   *
   * @return mixed
   */
  public function addUrlFiltersToQuery(mixed $query): mixed
  {
    $query = parent::addUrlFiltersToQuery($query);

    $filters = \Hubleto\Erp\Loader::getGlobalApp()->router()->urlParamAsArray('filters');

    switch ((int) ($filters['fCountryActive'] ?? 0)) {
      case 1: $query = $query->where($this->table . '.is_active', 1); break;
      case 2: $query = $query->where($this->table . '.is_active', 0); break;
    }

    if ((int) ($filters['fCountryEu'] ?? 0) == 1) {
      $query = $query->where($this->table . '.is_eu', 1);
    }

    return $query;
  }

  /**
   * Lookups offer only active countries.
   *
   * @param string $search
   *
   * @return mixed
   */
  public function prepareLookupQuery(string $search): mixed
  {
    return parent::prepareLookupQuery($search)->where($this->table . '.is_active', 1);
  }
}
