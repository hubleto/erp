<?php

namespace Hubleto\App\Community\Api\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Rate limit of API keys: at most `rate_limit_max_requests` calls in `rate_limit_period` seconds (see Services\RateLimiter).
 * Existing keys get 0 (unlimited), so they keep working until an administrator sets a limit.
 */
class Key_0006 extends Migration
{

  /**
   * Adds `rate_limit_max_requests` and `rate_limit_period`.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->addColumn('api_keys', 'rate_limit_max_requests', 'int(8) NOT NULL default 0', after: 'oauth_required_scope');
    $this->addColumn('api_keys', 'rate_limit_period', 'int(8) NOT NULL default 60', after: 'rate_limit_max_requests');
  }

  /**
   * Drops `rate_limit_max_requests` and `rate_limit_period`.
   *
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->dropColumn('api_keys', 'rate_limit_period');
    $this->dropColumn('api_keys', 'rate_limit_max_requests');
  }

  /**
   * No foreign keys.
   *
   * @return void
   */
  public function upgradeForeignKeys(): void
  {
  }

  /**
   * No foreign keys.
   *
   * @return void
   */
  public function downgradeForeignKeys(): void
  {
  }
}
