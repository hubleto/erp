<?php declare(strict_types=1);

namespace Hubleto\Erp\Services;

/**
 * Exact decimal arithmetic for money amounts, based on bcmath.
 *
 * Amounts are passed and returned as numeric strings (e.g. '1234.50'), so no precision is lost
 * in sums. Floats, integers, null and strings with a decimal comma are accepted on input.
 *
 * Usage:
 *   /** @var \Hubleto\Erp\Services\Money $money *\/
 *   $money = $this->getService(\Hubleto\Erp\Services\Money::class);
 *   $total = $money->round($money->sum(['10.10', '20.20', 0.1]));   // '30.40'
 */
class Money extends \Hubleto\Erp\Core
{

  /** Number of decimals used for intermediate results. */
  const SCALE = 10;

  /**
   * Converts any input to a normalized numeric string.
   *
   * @param mixed $amount Int, float, numeric string (dot or comma as the decimal separator, spaces allowed) or null.
   *
   * @return string Numeric string, '0' for empty or invalid input.
   */
  public function normalize(mixed $amount): string
  {
    if ($amount === null || $amount === '' || is_bool($amount)) return '0';
    if (is_int($amount)) return (string) $amount;
    if (is_float($amount)) {
      if (!is_finite($amount)) return '0';
      return $this->trimZeros(sprintf('%.' . self::SCALE . 'F', $amount));
    }

    $amount = str_replace([' ', "\u{00A0}"], '', trim((string) $amount));
    if (str_contains($amount, ',') && !str_contains($amount, '.')) $amount = str_replace(',', '.', $amount);
    else $amount = str_replace(',', '', $amount);

    if (!preg_match('/^[+-]?(\d+(\.\d*)?|\.\d+)$/', $amount)) return '0';
    if (str_starts_with($amount, '+')) $amount = substr($amount, 1);
    if (str_starts_with($amount, '.')) $amount = '0' . $amount;
    if (str_starts_with($amount, '-.')) $amount = '-0' . substr($amount, 1);

    return $amount;
  }

  /**
   * Adds all given amounts.
   *
   * @param mixed ...$amounts
   *
   * @return string
   */
  public function add(mixed ...$amounts): string
  {
    $result = '0';
    foreach ($amounts as $amount) $result = bcadd($result, $this->normalize($amount), self::SCALE);
    return $this->trimZeros($result);
  }

  /**
   * Subtracts $b from $a.
   *
   * @param mixed $a
   * @param mixed $b
   *
   * @return string
   */
  public function sub(mixed $a, mixed $b): string
  {
    return $this->trimZeros(bcsub($this->normalize($a), $this->normalize($b), self::SCALE));
  }

  /**
   * Multiplies $a by $b.
   *
   * @param mixed $a
   * @param mixed $b
   *
   * @return string
   */
  public function mul(mixed $a, mixed $b): string
  {
    return $this->trimZeros(bcmul($this->normalize($a), $this->normalize($b), self::SCALE));
  }

  /**
   * Divides $a by $b.
   *
   * @param mixed $a
   * @param mixed $b
   *
   * @throws \DivisionByZeroError When $b is zero.
   *
   * @return string
   */
  public function div(mixed $a, mixed $b): string
  {
    $b = $this->normalize($b);
    if ($this->isZero($b)) throw new \DivisionByZeroError('Division of a money amount by zero.');
    return $this->trimZeros(bcdiv($this->normalize($a), $b, self::SCALE));
  }

  /**
   * Rounds half away from zero (commercial rounding), e.g. 1.005 → 1.01, -1.005 → -1.01.
   *
   * @param mixed $amount
   * @param int $decimals
   *
   * @return string Amount with exactly $decimals decimals (e.g. '12.50').
   */
  public function round(mixed $amount, int $decimals = 2): string
  {
    $amount = $this->normalize($amount);
    $negative = str_starts_with($amount, '-');
    $abs = $negative ? substr($amount, 1) : $amount;

    $half = '0.' . str_repeat('0', $decimals) . '5';
    $rounded = bcadd(bcadd($abs, $half, $decimals + 1), '0', $decimals);

    if ($negative && bccomp($rounded, '0', $decimals) != 0) $rounded = '-' . $rounded;
    return $rounded;
  }

  /**
   * Sum of a list of amounts.
   *
   * @param array $amounts
   *
   * @return string
   */
  public function sum(array $amounts): string
  {
    return $this->add(...array_values($amounts));
  }

  /**
   * Compares two amounts.
   *
   * @param mixed $a
   * @param mixed $b
   *
   * @return int -1 if $a < $b, 0 if equal, 1 if $a > $b.
   */
  public function compare(mixed $a, mixed $b): int
  {
    return bccomp($this->normalize($a), $this->normalize($b), self::SCALE);
  }

  /**
   * True if the amounts differ by at most the tolerance.
   *
   * @param mixed $a
   * @param mixed $b
   * @param mixed $tolerance Non-negative amount, e.g. '0.01'.
   *
   * @return bool
   */
  public function equals(mixed $a, mixed $b, mixed $tolerance = '0'): bool
  {
    return $this->compare($this->abs($this->sub($a, $b)), $tolerance) <= 0;
  }

  /**
   * True if the amount is zero.
   *
   * @param mixed $amount
   *
   * @return bool
   */
  public function isZero(mixed $amount): bool
  {
    return $this->compare($amount, '0') == 0;
  }

  /**
   * True if the amount is below zero.
   *
   * @param mixed $amount
   *
   * @return bool
   */
  public function isNegative(mixed $amount): bool
  {
    return $this->compare($amount, '0') < 0;
  }

  /**
   * True if the amount is above zero.
   *
   * @param mixed $amount
   *
   * @return bool
   */
  public function isPositive(mixed $amount): bool
  {
    return $this->compare($amount, '0') > 0;
  }

  /**
   * Absolute value.
   *
   * @param mixed $amount
   *
   * @return string
   */
  public function abs(mixed $amount): string
  {
    $amount = $this->normalize($amount);
    return str_starts_with($amount, '-') ? substr($amount, 1) : $amount;
  }

  /**
   * Amount with the opposite sign.
   *
   * @param mixed $amount
   *
   * @return string
   */
  public function negate(mixed $amount): string
  {
    return $this->sub('0', $amount);
  }

  /**
   * The smaller of two amounts.
   *
   * @param mixed $a
   * @param mixed $b
   *
   * @return string
   */
  public function min(mixed $a, mixed $b): string
  {
    return $this->compare($a, $b) <= 0 ? $this->normalize($a) : $this->normalize($b);
  }

  /**
   * The larger of two amounts.
   *
   * @param mixed $a
   * @param mixed $b
   *
   * @return string
   */
  public function max(mixed $a, mixed $b): string
  {
    return $this->compare($a, $b) >= 0 ? $this->normalize($a) : $this->normalize($b);
  }

  /**
   * Percentage of an amount, not rounded (e.g. VAT: percent('100', '20') = '20').
   *
   * @param mixed $base
   * @param mixed $percent
   *
   * @return string
   */
  public function percent(mixed $base, mixed $percent): string
  {
    return $this->div($this->mul($base, $percent), '100');
  }

  /**
   * Splits a total by ratios so that the rounded parts sum exactly to the rounded total.
   * The rounding remainder is added to the part with the largest ratio.
   *
   * @param mixed $total
   * @param array $ratios List of non-negative ratios (keys are kept).
   * @param int $decimals
   *
   * @return array Parts with the same keys as $ratios.
   */
  public function allocate(mixed $total, array $ratios, int $decimals = 2): array
  {
    if (count($ratios) == 0) return [];

    $total = $this->round($total, $decimals);
    $ratioSum = $this->sum($ratios);

    $parts = [];
    if ($this->isZero($ratioSum)) {
      foreach ($ratios as $key => $ratio) $parts[$key] = $this->round('0', $decimals);
      $parts[array_key_first($ratios)] = $total;
      return $parts;
    }

    $largestKey = array_key_first($ratios);
    foreach ($ratios as $key => $ratio) {
      $parts[$key] = $this->round($this->div($this->mul($total, $ratio), $ratioSum), $decimals);
      if ($this->compare($ratio, $ratios[$largestKey]) > 0) $largestKey = $key;
    }

    $remainder = $this->sub($total, $this->sum($parts));
    if (!$this->isZero($remainder)) {
      $parts[$largestKey] = $this->round($this->add($parts[$largestKey], $remainder), $decimals);
    }

    return $parts;
  }

  /**
   * Converts a float to a normalized amount string.
   *
   * @param float $amount
   *
   * @return string
   */
  public function fromFloat(float $amount): string
  {
    return $this->normalize($amount);
  }

  /**
   * Converts an amount to float, e.g. for code which still uses floats.
   *
   * @param mixed $amount
   *
   * @return float
   */
  public function toFloat(mixed $amount): float
  {
    return (float) $this->normalize($amount);
  }

  /**
   * Removes trailing zeros of decimals ('1.2300' → '1.23', '5.000' → '5', '-0.00' → '0').
   *
   * @param string $amount
   *
   * @return string
   */
  protected function trimZeros(string $amount): string
  {
    if (str_contains($amount, '.')) $amount = rtrim(rtrim($amount, '0'), '.');
    if ($amount === '-0' || $amount === '' || $amount === '-') $amount = '0';
    return $amount;
  }

}
