<?php

namespace Hubleto\App\Community\Api\Models\Migrations;

use Hubleto\Framework\Migration;

class Permission_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('api_permissions');
    $this->createTable('api_permissions', [
      'id' => 'int(8) primary key auto_increment',
      'id_key' => 'int(8) NULL default NULL',
      'app' => 'varchar(255)',
      'controller' => 'varchar(255)',
    ], ['id', 'id_key']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('api_permissions');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('api_permissions', 'id_key', 'api_keys');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('api_permissions', 'id_key');
  }
}