<?php declare(strict_types=1);

namespace Hubleto\Erp\Services;

use Hubleto\App\Community\Settings\Models\Company;
use Hubleto\App\Community\Settings\Models\Country as CountryModel;

/**
 * Countries managed in Settings (Settings > Countries): lookups by id or ISO code, EU membership,
 * VAT ID prefixes, default currencies and the country of a company. Results are cached per request.
 *
 * Usage:
 *   /** @var \Hubleto\Erp\Services\Country $countries *\/
 *   $countries = $this->getService(\Hubleto\Erp\Services\Country::class);
 *   $sk = $countries->getByCode('SK');             // alpha-2 or alpha-3
 *   $countries->isEu((int) $sk['id']);             // true
 *   $countries->getCompanyCountry($idCompany);     // country of a company or null
 */
class Country extends \Hubleto\Erp\Core
{

  /** @var array<int, array> Countries loaded in this request, by id. */
  protected array $cacheById = [];

  /** @var array<string, int> Ids of countries by upper-case ISO codes. */
  protected array $cacheByCode = [];

  /**
   * Model of countries.
   *
   * @return CountryModel
   */
  protected function model(): CountryModel
  {
    /** @var CountryModel */
    return $this->getModel(CountryModel::class);
  }

  /**
   * Remembers a loaded country.
   *
   * @param array $country
   *
   * @return array
   */
  protected function remember(array $country): array
  {
    $id = (int) ($country['id'] ?? 0);
    if ($id <= 0) return [];
    $this->cacheById[$id] = $country;
    if (!empty($country['code'])) $this->cacheByCode[strtoupper((string) $country['code'])] = $id;
    if (!empty($country['iso2'])) $this->cacheByCode[strtoupper((string) $country['iso2'])] = $id;
    return $country;
  }

  /**
   * Country by id.
   *
   * @param int $idCountry
   *
   * @return array|null
   */
  public function getById(int $idCountry): ?array
  {
    if ($idCountry <= 0) return null;
    if (isset($this->cacheById[$idCountry])) return $this->cacheById[$idCountry];

    $country = $this->model()->record->where('id', $idCountry)->first()?->toArray();
    return is_array($country) ? $this->remember($country) : null;
  }

  /**
   * Country by its ISO 3166-1 alpha-2 (e.g. 'SK') or alpha-3 (e.g. 'SVK') code, case-insensitive.
   *
   * @param string $code
   *
   * @return array|null
   */
  public function getByCode(string $code): ?array
  {
    $code = strtoupper(trim($code));
    if ($code === '') return null;
    if (isset($this->cacheByCode[$code])) return $this->getById($this->cacheByCode[$code]);

    $column = strlen($code) == 2 ? 'iso2' : 'code';
    $country = $this->model()->record->where($column, $code)->first()?->toArray();
    return is_array($country) ? $this->remember($country) : null;
  }

  /**
   * Converts an ISO code to the alpha-2 form, e.g. 'SVK' → 'SK'.
   *
   * @param string $code Alpha-2 or alpha-3 code.
   *
   * @return string Alpha-2 code, '' if unknown.
   */
  public function normalizeCode(string $code): string
  {
    $code = strtoupper(trim($code));
    if (strlen($code) == 2) return $code;
    return CountryModel::ISO_ALPHA2[$code] ?? (string) ($this->getByCode($code)['iso2'] ?? '');
  }

  /**
   * Country of a company (Settings > Companies).
   *
   * @param int $idCompany
   *
   * @return array|null
   */
  public function getCompanyCountry(int $idCompany): ?array
  {
    if ($idCompany <= 0) return null;

    /** @var Company $mCompany */
    $mCompany = $this->getModel(Company::class);
    $idCountry = (int) $mCompany->record->where('id', $idCompany)->value('id_country');

    return $this->getById($idCountry);
  }

  /**
   * True if the country is a member state of the European Union.
   *
   * @param int $idCountry
   *
   * @return bool
   */
  public function isEu(int $idCountry): bool
  {
    return (bool) ($this->getById($idCountry)['is_eu'] ?? false);
  }

  /**
   * Id of the default currency of the country, 0 if not set.
   *
   * @param int $idCountry
   *
   * @return int
   */
  public function getDefaultCurrencyId(int $idCountry): int
  {
    return (int) ($this->getById($idCountry)['id_currency'] ?? 0);
  }

  /**
   * Prefix of VAT IDs in the country (e.g. 'SK', 'EL' for Greece), '' if not set.
   *
   * @param int $idCountry
   *
   * @return string
   */
  public function getVatIdPrefix(int $idCountry): string
  {
    return (string) ($this->getById($idCountry)['vat_id_prefix'] ?? '');
  }

  /**
   * Active countries ordered by name, e.g. for selections.
   *
   * @return array
   */
  public function getActive(): array
  {
    $countries = $this->model()->record->where('is_active', 1)->orderBy('name')->get()->toArray();
    foreach ($countries as $country) $this->remember($country);
    return $countries;
  }

}
