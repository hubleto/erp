<?php

namespace Hubleto\App\Community\Logs\Models\Migrations;

use Hubleto\Framework\Migration;

class RecordLog_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('logs_records');
    $this->createTable('logs_records', [
      'id' => 'int(8) primary key auto_increment',
      'datetime' => 'datetime',
      'type' => 'int(8)',
      'context' => 'varchar(255)',
      'model' => 'varchar(255)',
      'record_id' => 'int(8) NULL default NULL',
      'message' => 'varchar(255)',
      'priority' => 'int(8)',
      'id_user' => 'int(8) NULL default NULL',
      'ip' => 'varchar(255)',
    ], ['id', 'datetime', 'type', 'context', 'model', 'record_id', 'priority', 'id_user', 'ip']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('logs_records');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('logs_records', 'id_user', 'users', name: 'fk_logs_records_id_user');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('logs_records', 'id_user', 'fk_logs_records_id_user');
  }
}