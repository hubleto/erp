<?php declare(strict_types=1);

namespace Hubleto\Erp\Services;

use Hubleto\App\Community\Settings\Models\VatRate;

/**
 * VAT arithmetic (exact, through the Money service) and resolution of VAT rates stored in Settings (VatRate).
 *
 * Usage:
 *   /** @var \Hubleto\Erp\Services\Vat $vat *\/
 *   $vat = $this->getService(\Hubleto\Erp\Services\Vat::class);
 *   $vat->vatFromBase('100', '20');                 // '20.00'
 *   $vat->summarize($invoiceItems);                 // VAT recapitulation by rate
 *   $vat->resolveRate(['idCountry' => 1, 'date' => '2026-01-01']);
 */
class Vat extends \Hubleto\Erp\Core
{

  /**
   * Shortcut to the Money service.
   *
   * @return Money
   */
  protected function money(): Money
  {
    return $this->getService(Money::class);
  }

  /**
   * VAT amount for a base (amount excluding VAT).
   *
   * @param mixed $base
   * @param mixed $percent
   * @param int $decimals
   *
   * @return string
   */
  public function vatFromBase(mixed $base, mixed $percent, int $decimals = 2): string
  {
    return $this->money()->round($this->money()->percent($base, $percent), $decimals);
  }

  /**
   * Base (amount excluding VAT) for a gross amount (including VAT).
   *
   * @param mixed $gross
   * @param mixed $percent
   * @param int $decimals
   *
   * @return string
   */
  public function baseFromGross(mixed $gross, mixed $percent, int $decimals = 2): string
  {
    $m = $this->money();
    return $m->round($m->div($gross, $m->add('1', $m->div($percent, '100'))), $decimals);
  }

  /**
   * VAT amount included in a gross amount. Computed as gross − base, so that base + VAT = gross exactly.
   *
   * @param mixed $gross
   * @param mixed $percent
   * @param int $decimals
   *
   * @return string
   */
  public function vatFromGross(mixed $gross, mixed $percent, int $decimals = 2): string
  {
    $m = $this->money();
    return $m->round($m->sub($gross, $this->baseFromGross($gross, $percent, $decimals)), $decimals);
  }

  /**
   * Gross amount (including VAT) for a base. Computed as base + rounded VAT.
   *
   * @param mixed $base
   * @param mixed $percent
   * @param int $decimals
   *
   * @return string
   */
  public function grossFromBase(mixed $base, mixed $percent, int $decimals = 2): string
  {
    $m = $this->money();
    return $m->round($m->add($m->round($base, $decimals), $this->vatFromBase($base, $percent, $decimals)), $decimals);
  }

  /**
   * Groups items by VAT rate (VAT recapitulation).
   *
   * @param array $items List of items (arrays).
   * @param array $keys Names of the item keys: 'rate' (VAT %), 'base' (amount excl. VAT) and 'vat' (VAT amount, optional;
   *                    computed from the base when missing). Items with '_toBeDeleted_' are skipped.
   * @param int $decimals
   *
   * @return array List of ['rate' => '20', 'base' => '100.00', 'vat' => '20.00', 'gross' => '120.00'], ordered by rate descending.
   */
  public function summarize(array $items, array $keys = [], int $decimals = 2): array
  {
    $m = $this->money();
    $rateKey = $keys['rate'] ?? 'vat';
    $baseKey = $keys['base'] ?? 'price_excl_vat';
    $vatKey = $keys['vat'] ?? 'price_vat';

    $groups = [];
    foreach ($items as $item) {
      if (!empty($item['_toBeDeleted_'])) continue;

      $rate = $m->normalize($item[$rateKey] ?? 0);
      $base = $m->normalize($item[$baseKey] ?? 0);
      $vat = isset($item[$vatKey]) && $item[$vatKey] !== '' ? $m->normalize($item[$vatKey]) : $m->percent($base, $rate);

      if (!isset($groups[$rate])) $groups[$rate] = ['rate' => $rate, 'base' => '0', 'vat' => '0', 'gross' => '0'];
      $groups[$rate]['base'] = $m->add($groups[$rate]['base'], $base);
      $groups[$rate]['vat'] = $m->add($groups[$rate]['vat'], $vat);
    }

    foreach ($groups as $rate => $group) {
      $groups[$rate]['base'] = $m->round($group['base'], $decimals);
      $groups[$rate]['vat'] = $m->round($group['vat'], $decimals);
      $groups[$rate]['gross'] = $m->round($m->add($groups[$rate]['base'], $groups[$rate]['vat']), $decimals);
    }

    uasort($groups, fn($a, $b) => $m->compare($b['rate'], $a['rate']));

    return array_values($groups);
  }

  /**
   * Resolves the VAT rate from Settings (VatRate) valid on the date.
   *
   * Query keys:
   *   - vat: explicit percent (wins over everything),
   *   - idVatRate: a specific VatRate,
   *   - idCountry: country of the rate (rates without a country apply to all countries),
   *   - date: Y-m-d, default today,
   *   - type: VatRate::TYPE_* (standard, reduced, ...); without it, the default rate is used.
   *
   * @param array $query
   *
   * @return array ['percent' => string, 'idVatRate' => int, 'code' => string, 'type' => int, 'note' => string, 'source' => string]
   */
  public function resolveRate(array $query): array
  {
    if (isset($query['vat']) && $query['vat'] !== '' && $query['vat'] !== null) {
      return [
        'percent' => $this->money()->normalize($query['vat']),
        'idVatRate' => 0, 'code' => '', 'type' => VatRate::TYPE_STANDARD, 'note' => '', 'source' => 'explicit',
      ];
    }

    /** @var VatRate $mVatRate */
    $mVatRate = $this->getModel(VatRate::class);

    $idVatRate = (int) ($query['idVatRate'] ?? 0);
    if ($idVatRate > 0) {
      $rate = $mVatRate->record->where($mVatRate->table . '.id', $idVatRate)->first();
      if ($rate) return $this->formatRate($rate, 'vatRate');
    }

    $date = (string) ($query['date'] ?? date('Y-m-d'));
    $idCountry = (int) ($query['idCountry'] ?? 0);
    $type = (int) ($query['type'] ?? 0);

    if ($type > 0) {
      $rate = $this->findRate($mVatRate, $idCountry, $date, $type, false);
      if ($rate) return $this->formatRate($rate, 'dated');
    }

    $rate = $this->findRate($mVatRate, $idCountry, $date, 0, true);
    if ($rate) return $this->formatRate($rate, 'default');

    return ['percent' => '0', 'idVatRate' => 0, 'code' => '', 'type' => VatRate::TYPE_ZERO, 'note' => '', 'source' => 'fallback'];
  }

  /**
   * Finds a VatRate valid on the date. Rates of the country win over rates without a country.
   *
   * @param VatRate $mVatRate
   * @param int $idCountry
   * @param string $date
   * @param int $type
   * @param bool $defaultOnly
   *
   * @return mixed The rate or null.
   */
  protected function findRate(VatRate $mVatRate, int $idCountry, string $date, int $type, bool $defaultOnly): mixed
  {
    $table = $mVatRate->table;

    $query = $mVatRate->record
      ->where(function ($q) use ($table, $date) {
        $q->whereNull($table . '.valid_from')->orWhere($table . '.valid_from', '<=', $date);
      })
      ->where(function ($q) use ($table, $date) {
        $q->whereNull($table . '.valid_to')->orWhere($table . '.valid_to', '>=', $date);
      })
      ->where(function ($q) use ($table, $idCountry) {
        if ($idCountry > 0) $q->where($table . '.id_country', $idCountry)->orWhereNull($table . '.id_country');
        else $q->whereNull($table . '.id_country');
      })
    ;

    if ($type > 0) $query = $query->where($table . '.type', $type);
    if ($defaultOnly) $query = $query->where($table . '.is_default', 1);

    return $query->orderByRaw($table . '.id_country is null asc')->first();
  }

  /**
   * Converts a VatRate record to the result of resolveRate(). Zero, exempt and reverse-charge rates have 0 %.
   *
   * @param mixed $rate
   * @param string $source
   *
   * @return array
   */
  protected function formatRate(mixed $rate, string $source): array
  {
    $type = (int) $rate->type;
    $notes = [
      VatRate::TYPE_EXEMPT => $this->translate('VAT exempt'),
      VatRate::TYPE_REVERSE_CHARGE => $this->translate('Reverse charge'),
    ];
    $zeroTypes = [VatRate::TYPE_ZERO, VatRate::TYPE_EXEMPT, VatRate::TYPE_REVERSE_CHARGE];

    return [
      'percent' => in_array($type, $zeroTypes) ? '0' : $this->money()->normalize($rate->percent),
      'idVatRate' => (int) $rate->id,
      'code' => (string) $rate->code,
      'type' => $type,
      'note' => $notes[$type] ?? '',
      'source' => $source,
    ];
  }

}
