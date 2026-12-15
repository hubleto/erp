<?php

namespace Hubleto\App\Community\Workflow\Models\Migrations;

use Hubleto\Framework\Migration;

class WorkflowStep_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('workflow_steps');
    $this->createTable('workflow_steps', [
      'id' => 'int(8) primary key auto_increment',
      'id_workflow' => 'int(8) NULL default NULL',
      'name' => 'varchar(255)',
      'order' => 'int(255)',
      'color' => 'char(10)',
      'tag' => 'varchar(255)',
      'probability' => 'int(255)',
    ], ['id', 'id_workflow', 'order', 'probability']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('workflow_steps');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('workflow_steps', 'id_workflow', 'workflows');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('workflow_steps', 'id_workflow');
  }
}