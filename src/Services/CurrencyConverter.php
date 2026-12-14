<?php declare(strict_types=1);

namespace Hubleto\Erp\Services;

use Hubleto\App\Community\Settings\Models\CurrencyRate;
use Hubleto\App\Community\Settings\Services\Currency as CurrencyService;

/**
 * Converts amounts between currencies, using the rates in Settings (CurrencyRate: units of the default currency
 * for 1 unit of the currency, valid from a date). Exact arithmetic through the Money service.
 *
 * Usage:
 *   /** @var \Hubleto\Erp\Services\CurrencyConverter $converter *\/
 *   $converter = $this->getService(\Hubleto\Erp\Services\CurrencyConverter::class);
 *   $eur = $converter->convert('100', $idUsd, $idEur, '2026-03-31'); // null if a rate is missing
 */
class CurrencyConverter extends \Hubleto\Erp\Core
{

  /**
   * Id of the default currency (Settings).
   *
   * @return int
   */
  public function getDefaultCurrencyId(): int
  {
    /** @var CurrencyService $currencyService */
    $currencyService = $this->getService(CurrencyService::class);
    return $currencyService->getDefaultCurrencyId();
  }

  /**
   * Units of the default currency for 1 unit of the given currency, valid on the date.
   *
   * @param int $idCurrency
   * @param string $date Y-m-d
   *
   * @return string|null Rate as a numeric string, '1' for the default currency, null if no rate is known.
   */
  public function getRateToDefault(int $idCurrency, string $date): ?string
  {
    if ($idCurrency <= 0 || $idCurrency === $this->getDefaultCurrencyId()) return '1';

    /** @var CurrencyRate $mRate */
    $mRate = $this->getModel(CurrencyRate::class);
    $rate = $mRate->record
      ->where($mRate->table . '.id_currency', $idCurrency)
      ->where($mRate->table . '.valid_from', '<=', $date)
      ->orderBy($mRate->table . '.valid_from', 'desc')
      ->first()
    ;

    if (!$rate) return null;

    /** @var Money $money */
    $money = $this->getService(Money::class);
    $value = $money->normalize($rate->rate_to_default);

    return $money->isPositive($value) ? $value : null;
  }

  /**
   * Exchange rate between two currencies: units of $idTo for 1 unit of $idFrom.
   *
   * @param int $idFrom
   * @param int $idTo
   * @param string $date Y-m-d
   *
   * @return string|null Null if a rate is missing.
   */
  public function getRate(int $idFrom, int $idTo, string $date): ?string
  {
    if ($idFrom <= 0 || $idTo <= 0 || $idFrom === $idTo) return '1';

    $rateFrom = $this->getRateToDefault($idFrom, $date);
    $rateTo = $this->getRateToDefault($idTo, $date);
    if ($rateFrom === null || $rateTo === null) return null;

    /** @var Money $money */
    $money = $this->getService(Money::class);
    return $money->div($rateFrom, $rateTo);
  }

  /**
   * Converts an amount between currencies.
   *
   * @param mixed $amount
   * @param int $idFrom
   * @param int $idTo
   * @param string $date Y-m-d
   * @param int|null $decimals Rounds the result if set.
   *
   * @return string|null Null if a rate is missing.
   */
  public function convert(mixed $amount, int $idFrom, int $idTo, string $date, ?int $decimals = 2): ?string
  {
    $rate = $this->getRate($idFrom, $idTo, $date);
    if ($rate === null) return null;

    /** @var Money $money */
    $money = $this->getService(Money::class);
    $result = $money->mul($amount, $rate);

    return $decimals === null ? $result : $money->round($result, $decimals);
  }

}
