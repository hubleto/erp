<?php

namespace Hubleto\App\Community\Api\Crons;

use Hubleto\App\Community\Api\Models\Usage;

/**
 * Deletes calls older than `api/usageRetentionDays` (default DEFAULT_RETENTION_DAYS) from the usage log, once a day.
 * 0 = keep forever. At least MIN_RETENTION_DAYS are kept, because the rate limits count the calls of the last day (see Services\RateLimiter).
 */
class CleanUsages extends \Hubleto\Erp\Cron
{
  public string $schedulingPattern = '20 3 * * *';

  /** Number of days the usage log is kept, if `api/usageRetentionDays` is not set. */
  public const DEFAULT_RETENTION_DAYS = 90;

  /** Minimum number of days the usage log is kept: the longest period of a rate limit is 1 day. */
  public const MIN_RETENTION_DAYS = 1;

  /** Number of rows deleted in one query, so a large log does not lock the table for long. */
  public const DELETE_BATCH_SIZE = 10000;

  /**
   * Deletes the old calls in batches.
   *
   * @return void
   */
  public function run(): void
  {
    $retentionDays = $this->config()->getAsInteger('api/usageRetentionDays', self::DEFAULT_RETENTION_DAYS);
    if ($retentionDays <= 0) return;

    $cutoff = date('Y-m-d H:i:s', strtotime('-' . max(self::MIN_RETENTION_DAYS, $retentionDays) . ' days'));

    /** @var Usage */
    $mUsage = $this->getModel(Usage::class);

    $deleted = 0;
    do {
      $count = (int) $mUsage->record->where('used_on', '<', $cutoff)->limit(self::DELETE_BATCH_SIZE)->delete();
      $deleted += $count;
    } while ($count === self::DELETE_BATCH_SIZE);

    $this->logger()->info('Api: ' . $deleted . ' calls older than ' . $cutoff . ' deleted from the usage log.');
  }

}
