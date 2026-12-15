<?php

namespace Hubleto\App\Community\Logs\Models\Migrations;

use Hubleto\Framework\Migration;

class RequestLog_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('logs_requests');
    $this->createTable('logs_requests', [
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
    $this->dropTable('logs_requests');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('logs_requests', 'id_user', 'users', name: 'fk_logs_requests_id_user');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('logs_requests', 'id_user', 'fk_logs_requests_id_user');
  }
}
