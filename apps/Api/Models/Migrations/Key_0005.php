<?php

namespace Hubleto\App\Community\Api\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * API keys:
 *   - only the hash of a key is stored (`key_hash`, SHA-256), and its beginning for the UI (`key_prefix`, see Services\KeyGenerator).
 *     Existing keys are hashed in place, so they keep working. The plain key (`key`) is dropped.
 *   - a key may become valid in the future (`valid_from`).
 */
class Key_0005 extends Migration
{

  /**
   * Adds `key_hash`, `key_prefix` and `valid_from`, hashes the existing keys and drops `key`.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->addColumn('api_keys', 'key_hash', 'char(64) NULL default NULL', after: 'id');
    $this->addUnique('api_keys', 'key_hash');
    $this->addColumn('api_keys', 'key_prefix', 'varchar(12) NULL default NULL', after: 'key_hash');
    $this->addColumn('api_keys', 'valid_from', 'datetime NULL default NULL', index: true, after: 'key_prefix');

    $this->db->execute("update `api_keys` set `key_hash` = sha2(`key`, 256), `key_prefix` = left(`key`, 12) where ifnull(`key`, '') <> ''");

    $this->dropColumn('api_keys', 'key');
  }

  /**
   * Restores the column `key`. The keys can not be restored from their hashes: all keys must be generated again.
   *
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->addColumn('api_keys', 'key', 'varchar(255) NULL default NULL', index: true, after: 'id');
    $this->dropColumn('api_keys', 'valid_from');
    $this->dropColumn('api_keys', 'key_prefix');
    $this->dropColumn('api_keys', 'key_hash');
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
