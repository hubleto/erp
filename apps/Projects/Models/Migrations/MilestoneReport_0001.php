<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class MilestoneReport_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('projects_milestone_reports');
    $this->createTable('projects_milestone_reports', [
      'id' => 'int(8) primary key auto_increment',
      'id_milestone' => 'int(8) NULL default NULL',
      'summary' => 'varchar(255)',
      'details' => 'text',
      'progress_percent' => 'int(255)',
      'date_report' => 'date',
      'id_reported_by' => 'int(8) NULL default NULL',
    ], ['id', 'id_milestone', 'progress_percent', 'date_report', 'id_reported_by']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('projects_milestone_reports');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('projects_milestone_reports', 'id_milestone', 'projects_milestones');
    $this->addForeignKey('projects_milestone_reports', 'id_reported_by', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('projects_milestone_reports', 'id_milestone');
    $this->dropForeignKey('projects_milestone_reports', 'id_reported_by');
  }
}