<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class ProjectActivity_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('project_activities');
    $this->createTable('project_activities', [
      'id' => 'int(8) primary key auto_increment',
      'subject' => 'varchar(255)',
      'location' => 'varchar(255)',
      'online_meeting_link' => 'varchar(255)',
      'description' => 'text',
      'id_activity_type' => 'int(8) NULL default NULL',
      'date_start' => 'date',
      'time_start' => 'time',
      'date_end' => 'date',
      'time_end' => 'time',
      'recurrence' => 'text',
      'all_day' => 'int(1)',
      'completed' => 'int(1)',
      'meeting_minutes_link' => 'varchar(255)',
      'meeting_minutes' => 'text',
      'id_owner' => 'int(8) NULL default NULL',
      'id_project' => 'int(8) NULL default NULL',
      'id_contact' => 'int(8) NULL default NULL',
    ], ['id', 'id_activity_type', 'date_start', 'time_start', 'date_end', 'time_end', 'all_day', 'completed', 'id_owner', 'id_project', 'id_contact']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('project_activities');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('project_activities', 'id_activity_type', 'activity_types', onDelete: 'SET NULL', onUpdate: 'SET NULL');
    $this->addForeignKey('project_activities', 'id_owner', 'users');
    $this->addForeignKey('project_activities', 'id_project', 'projects');
    $this->addForeignKey('project_activities', 'id_contact', 'contacts');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('project_activities', 'id_activity_type');
    $this->dropForeignKey('project_activities', 'id_owner');
    $this->dropForeignKey('project_activities', 'id_project');
    $this->dropForeignKey('project_activities', 'id_contact');
  }
}