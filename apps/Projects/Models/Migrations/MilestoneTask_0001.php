<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class MilestoneTask_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('projects_milestones_tasks');
    $this->createTable('projects_milestones_tasks', [
      'id' => 'int(8) primary key auto_increment',
      'id_milestone' => 'int(8) NULL default NULL',
      'id_task' => 'int(8) NULL default NULL',
    ], ['id', 'id_milestone', 'id_task']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('projects_milestones_tasks');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('projects_milestones_tasks', 'id_milestone', 'projects_milestones', name: 'fk__projects_milestones_tasks__id_milestone');
    $this->addForeignKey('projects_milestones_tasks', 'id_task', 'tasks', name: 'fk__projects_milestones_tasks__id_task');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('projects_milestones_tasks', 'id_milestone', 'fk__projects_milestones_tasks__id_milestone');
    $this->dropForeignKey('projects_milestones_tasks', 'id_task', 'fk__projects_milestones_tasks__id_task');
  }
}