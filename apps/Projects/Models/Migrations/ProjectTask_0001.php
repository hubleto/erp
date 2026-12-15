<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class ProjectTask_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('projects_tasks');
    $this->createTable('projects_tasks', [
      'id' => 'int(8) primary key auto_increment',
      'id_project' => 'int(8) NULL default NULL',
      'id_task' => 'int(8) NULL default NULL',
    ], ['id', 'id_project', 'id_task']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('projects_tasks');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('projects_tasks', 'id_project', 'projects');
    $this->addForeignKey('projects_tasks', 'id_task', 'tasks');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('projects_tasks', 'id_project');
    $this->dropForeignKey('projects_tasks', 'id_task');
  }
}