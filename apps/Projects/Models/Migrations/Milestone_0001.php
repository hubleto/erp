<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class Milestone_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('projects_milestones');
    $this->createTable('projects_milestones', [
      'id' => 'int(8) primary key auto_increment',
      'id_project' => 'int(8) NULL default NULL',
      'title' => 'varchar(255)',
      'date_due' => 'date',
      'expected_output' => 'text',
      'description' => 'text',
      'color' => 'char(10)',
      'is_closed' => 'int(1)',
    ], ['id', 'id_project', 'is_closed', 'date_due']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('projects_milestones');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('projects_milestones', 'id_project', 'projects');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('projects_milestones', 'id_project');
  }
}