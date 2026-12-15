<?php

namespace Hubleto\App\Community\Usage\Models\Migrations;

use Hubleto\Framework\Migration;

class Log_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('usage_log');
    $this->createTable('usage_log', [
      'id' => 'int(8) primary key auto_increment',
      'datetime' => 'datetime',
      'ip' => 'varchar(255)',
      'route' => 'varchar(255)',
      'params' => 'varchar(255)',
      'message' => 'varchar(255)',
      'id_user' => 'int(8) NULL default NULL',
    ], ['id', 'datetime', 'id_user']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('usage_log');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('usage_log', 'id_user', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('usage_log', 'id_user');
  }
}