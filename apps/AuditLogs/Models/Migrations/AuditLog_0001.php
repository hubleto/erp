<?php

namespace Hubleto\App\Community\AuditLogs\Models\Migrations;

use Hubleto\Framework\Migration;

class AuditLog_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('audit_logs');
    $this->createTable('audit_logs', [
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
    $this->dropTable('audit_logs');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('audit_logs', 'id_user', 'users', name: 'fk__audit_logs__id_user');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('audit_logs', 'id_user', 'fk__audit_logs__id_user');
  }
}