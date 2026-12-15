<?php

namespace Hubleto\App\Community\Api\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * API keys: the IP lists (`ip_address_whitelist`, `ip_address_blacklist`) become `text`, because `varchar(255)`
 * is too short for real lists. The lists are enforced since this version (see Services\IpFilter).
 */
class Key_0004 extends Migration
{

  /**
   * Changes the IP lists to `text`.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->changeColumn('api_keys', 'ip_address_blacklist', 'ip_address_blacklist', 'text NULL default NULL');
    $this->changeColumn('api_keys', 'ip_address_whitelist', 'ip_address_whitelist', 'text NULL default NULL');
  }

  /**
   * Changes the IP lists back to `varchar(255)`. Longer lists are truncated.
   *
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->db->execute('update `api_keys` set `ip_address_blacklist` = left(`ip_address_blacklist`, 255), `ip_address_whitelist` = left(`ip_address_whitelist`, 255)');
    $this->changeColumn('api_keys', 'ip_address_blacklist', 'ip_address_blacklist', 'varchar(255) NULL default NULL');
    $this->changeColumn('api_keys', 'ip_address_whitelist', 'ip_address_whitelist', 'varchar(255) NULL default NULL');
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
