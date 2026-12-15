<?php

namespace Hubleto\App\Community\Api\Models\Migrations;

use Hubleto\Framework\Migration;

class Usage_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('api_usages');
    $this->createTable('api_usages', [
      'id' => 'int(8) primary key auto_increment',
      'id_key' => 'int(8) NULL default NULL',
      'app' => 'varchar(255)',
      'controller' => 'varchar(255)',
      'used_on' => 'datetime',
      'ip_address' => 'varchar(255)',
      'status' => 'varchar(255)',
    ], ['id', 'id_key', 'app', 'controller', 'used_on', 'ip_address']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('api_usages');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('api_usages', 'id_key', 'api_keys');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('api_usages', 'id_key');
  }
}