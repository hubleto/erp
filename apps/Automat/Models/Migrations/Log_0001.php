<?php

namespace Hubleto\App\Community\Automat\Models\Migrations;

use Hubleto\Framework\Migration;

// Log of automats, written by actions of automats (Services\ActionHelper::log()).
class Log_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('automats_logs');
    $this->createTable('automats_logs', [
      'id' => 'int(8) primary key auto_increment',
      'logged_on' => 'datetime',
      'level' => 'varchar(20)',
      'id_automat' => 'int(8) NULL default NULL',
      'action' => 'varchar(255)',
      'message' => 'text',
      'record_model' => 'varchar(255)',
      'record_id' => 'int(8) NULL default NULL',
      'id_user' => 'int(8) NULL default NULL',
    ], ['id', 'logged_on', 'level', 'id_automat', 'record' => ['record_model', 'record_id'], 'id_user']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('automats_logs');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('automats_logs', 'id_automat', 'automats', onDelete: 'SET NULL', name: 'fk_automats_logs_id_automat');
    $this->addForeignKey('automats_logs', 'id_user', 'users', onDelete: 'SET NULL', name: 'fk_automats_logs_id_user');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('automats_logs', 'id_automat', 'fk_automats_logs_id_automat');
    $this->dropForeignKey('automats_logs', 'id_user', 'fk_automats_logs_id_user');
  }
}
