<?php

namespace Hubleto\App\Community\Workflow\Models\Migrations;

use Hubleto\Framework\Migration;

class WorkflowHistory_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('workflow_history');
    $this->createTable('workflow_history', [
      'id' => 'int(8) primary key auto_increment',
      'model' => 'varchar(255)',
      'record_id' => 'int(255)',
      'datetime_change' => 'datetime',
      'id_user' => 'int(8) NULL default NULL',
      'id_workflow' => 'int(8) NULL default NULL',
      'id_workflow_step' => 'int(8) NULL default NULL',
    ], ['id', 'model', 'record_id', 'datetime_change', 'id_user', 'id_workflow', 'id_workflow_step']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('workflow_history');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('workflow_history', 'id_user', 'users');
    $this->addForeignKey('workflow_history', 'id_workflow', 'workflows');
    $this->addForeignKey('workflow_history', 'id_workflow_step', 'workflow_steps');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('workflow_history', 'id_user');
    $this->dropForeignKey('workflow_history', 'id_workflow');
    $this->dropForeignKey('workflow_history', 'id_workflow_step');
  }
}