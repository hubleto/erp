<?php

namespace Hubleto\App\Community\Api\Services;

use Hubleto\App\Community\Api\Models\RecordManagers\Key as KeyRecord;
use Hubleto\App\Community\Api\Models\Usage;
use Hubleto\Framework\Exceptions\GeneralException;

/**
 * Rate limits of `api/call`, counted in the usage log (`api_usages`), with no other storage:
 *   - per API key: at most `rate_limit_max_requests` calls in `rate_limit_period` seconds (sliding window);
 *   - per IP address: at most `api/maxFailedAuthentications` calls refused with HTTP status 401 in FAILED_AUTHENTICATIONS_PERIOD seconds.
 * Refused calls get HTTP status 429 and the header Retry-After. Messages are in English only, they are returned to external callers.
 * Known limit: counting and logging is not atomic, so parallel calls can exceed a limit by a few calls.
 */
class RateLimiter extends \Hubleto\Erp\Core
{

  /** Period of the limit of failed authentications, in seconds. */
  public const FAILED_AUTHENTICATIONS_PERIOD = 600;

  /** Maximum number of failed authentications from one IP address in the period, if `api/maxFailedAuthentications` is not set. */
  public const DEFAULT_MAX_FAILED_AUTHENTICATIONS = 20;

  /**
   * Returns the maximum number of failed authentications from one IP address in FAILED_AUTHENTICATIONS_PERIOD. 0 = unlimited.
   *
   * @return int
   */
  public function getMaxFailedAuthentications(): int
  {
    return max(0, $this->config()->getAsInteger('api/maxFailedAuthentications', self::DEFAULT_MAX_FAILED_AUTHENTICATIONS));
  }

  /**
   * Refuses calls from an IP address with too many failed authentications (calls refused with HTTP status 401) in the period.
   * Runs before the API key is looked up, so a caller guessing keys or tokens is stopped early.
   *
   * @param string $ip IP address of the caller.
   *
   * @throws GeneralException With code 429 if the limit is exceeded.
   *
   * @return void
   */
  public function checkFailedAuthentications(string $ip): void
  {
    $max = $this->getMaxFailedAuthentications();
    if ($max <= 0) return;

    $window = $this->getWindow(['ip_address' => $ip, 'http_status' => 401], self::FAILED_AUTHENTICATIONS_PERIOD);

    if ($window['count'] >= $max) {
      header('Retry-After: ' . $window['reset']);
      throw new GeneralException('Too many failed authentications. Try again later.', 429);
    }
  }

  /**
   * Refuses calls over the rate limit of the API key. Sends the headers X-RateLimit-Limit, X-RateLimit-Remaining
   * and X-RateLimit-Reset (seconds until the oldest call leaves the period). Does nothing for keys without a limit.
   * All logged calls of the key count, also refused ones, so a caller that keeps calling while limited stays limited.
   *
   * @param KeyRecord $key Authenticated API key.
   *
   * @throws GeneralException With code 429 if the limit is exceeded.
   *
   * @return void
   */
  public function checkKey(KeyRecord $key): void
  {
    $max = (int) ($key->rate_limit_max_requests ?? 0);
    if ($max <= 0) return;

    $period = max(1, (int) ($key->rate_limit_period ?? 60));
    $window = $this->getWindow(['id_key' => (int) $key->id], $period);
    $exceeded = $window['count'] >= $max;

    header('X-RateLimit-Limit: ' . $max);
    header('X-RateLimit-Remaining: ' . ($exceeded ? 0 : $max - $window['count'] - 1));
    header('X-RateLimit-Reset: ' . $window['reset']);

    if ($exceeded) {
      header('Retry-After: ' . $window['reset']);
      throw new GeneralException('Rate limit of the API key exceeded. Try again later.', 429);
    }
  }

  /**
   * Counts the logged calls matching the conditions in the last `$period` seconds.
   *
   * @param array<string, int|string> $conditions Column => value conditions on `api_usages`.
   * @param int $period Length of the window, in seconds.
   *
   * @return array{count: int, reset: int} Number of calls, and seconds until the oldest of them leaves the window (the period if there is none).
   */
  public function getWindow(array $conditions, int $period): array
  {
    $now = time();

    /** @var Usage */
    $mUsage = $this->getModel(Usage::class);

    $query = $mUsage->record->where('used_on', '>=', date('Y-m-d H:i:s', $now - $period));
    foreach ($conditions as $column => $value) {
      $query = $query->where($column, $value);
    }

    $row = $query->toBase()->selectRaw('count(*) as cnt, min(used_on) as oldest')->first();

    $count = (int) ($row->cnt ?? 0);
    $oldest = empty($row->oldest) ? false : strtotime((string) $row->oldest);

    return [
      'count' => $count,
      'reset' => $oldest === false ? $period : max(1, $oldest + $period - $now),
    ];
  }

}
