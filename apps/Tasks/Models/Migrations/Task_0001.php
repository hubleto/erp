<?php

namespace Hubleto\App\Community\Tasks\Models\Migrations;

use Hubleto\Framework\Migration;

class Task_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('tasks');
    $this->createTable('tasks', [
      'id' => 'int(8) primary key auto_increment',
      'identifier' => 'varchar(255)',
      'title' => 'varchar(255)',
      'description' => 'text',
      'id_customer' => 'int(8) NULL default NULL',
      'id_contact' => 'int(8) NULL default NULL',
      'id_developer' => 'int(8) NULL default NULL',
      'id_tester' => 'int(8) NULL default NULL',
      'priority' => 'int(255)',
      'hours_estimation' => 'decimal(14, 2)',
      'duration_days' => 'int(255)',
      'date_start' => 'date',
      'date_deadline' => 'date',
      'id_workflow' => 'int(8) NULL default NULL',
      'id_workflow_step' => 'int(8) NULL default NULL',
      'is_chargeable' => 'int(1)',
      'is_milestone' => 'int(1)',
      'is_closed' => 'int(1)',
      'shared_folder' => 'varchar(255)',
      'notes' => 'text',
      'date_created' => 'datetime',
    ], ['id', 'id_customer', 'id_contact', 'id_developer', 'id_tester', 'priority', 'duration_days', 'date_start', 'date_deadline', 'id_workflow', 'id_workflow_step', 'is_chargeable', 'is_milestone', 'is_closed', 'date_created']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('tasks');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('tasks', 'id_customer', 'customers');
    $this->addForeignKey('tasks', 'id_contact', 'contacts');
    $this->addForeignKey('tasks', 'id_developer', 'users');
    $this->addForeignKey('tasks', 'id_tester', 'users');
    $this->addForeignKey('tasks', 'id_workflow', 'workflows');
    $this->addForeignKey('tasks', 'id_workflow_step', 'workflow_steps');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('tasks', 'id_customer');
    $this->dropForeignKey('tasks', 'id_contact');
    $this->dropForeignKey('tasks', 'id_developer');
    $this->dropForeignKey('tasks', 'id_tester');
    $this->dropForeignKey('tasks', 'id_workflow');
    $this->dropForeignKey('tasks', 'id_workflow_step');
  }
}