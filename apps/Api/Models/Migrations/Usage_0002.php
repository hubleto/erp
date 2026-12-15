<?php

namespace Hubleto\App\Community\Api\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Usage log of API calls:
 *   - failed calls are logged too, with the HTTP status and the error (`http_status`, `error`);
 *   - duration, user agent and the request ID sent to the caller in the header X-Request-Id;
 *   - indexes for the rate limits, which count the calls of a key or of an IP address in a period (see Services\RateLimiter).
 */
class Usage_0002 extends Migration
{

  /**
   * Adds the columns and the indexes.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->addColumn('api_usages', 'http_status', 'int(4) NULL default NULL', after: 'status');
    $this->addColumn('api_usages', 'error', 'varchar(255) NULL default NULL', after: 'http_status');
    $this->addColumn('api_usages', 'duration_ms', 'int(8) NULL default NULL', after: 'error');
    $this->addColumn('api_usages', 'user_agent', 'varchar(255) NULL default NULL', after: 'duration_ms');
    $this->addColumn('api_usages', 'request_id', 'char(16) NULL default NULL', index: true, after: 'user_agent');
    $this->addIndex('api_usages', ['id_key', 'used_on'], 'id_key_used_on');
    $this->addIndex('api_usages', ['ip_address', 'used_on'], 'ip_address_used_on');
  }

  /**
   * Drops the columns and the indexes.
   *
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->dropIndex('api_usages', 'ip_address_used_on');
    $this->dropIndex('api_usages', 'id_key_used_on');
    $this->dropColumn('api_usages', 'request_id');
    $this->dropColumn('api_usages', 'user_agent');
    $this->dropColumn('api_usages', 'duration_ms');
    $this->dropColumn('api_usages', 'error');
    $this->dropColumn('api_usages', 'http_status');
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
