<?php

namespace Hubleto\App\Community\Api\Models\Migrations;

use Hubleto\Framework\Migration;

class Key_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('api_keys');
    $this->createTable('api_keys', [
      'id' => 'int(8) primary key auto_increment',
      'key' => 'varchar(255)',
      'valid_until' => 'datetime',
      'is_enabled' => 'int(1)',
      'notes' => 'text',
      'ip_address_blacklist' => 'varchar(255)',
      'ip_address_whitelist' => 'varchar(255)',
      'id_created_by' => 'int(8) NULL default NULL',
      'created' => 'datetime',
    ], ['id', 'key', 'valid_until', 'is_enabled', 'id_created_by', 'created']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('api_keys');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('api_keys', 'id_created_by', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('api_keys', 'id_created_by');
  }
}