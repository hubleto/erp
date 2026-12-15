<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class Project_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('projects');
    $this->createTable('projects', [
      'id' => 'int(8) primary key auto_increment',
      'id_deal' => 'int(8) NULL default NULL',
      'id_customer' => 'int(8) NULL default NULL',
      'id_contact' => 'int(8) NULL default NULL',
      'identifier' => 'varchar(255)',
      'title' => 'varchar(255)',
      'description' => 'text',
      'id_main_developer' => 'int(8) NULL default NULL',
      'id_project_manager' => 'int(8) NULL default NULL',
      'id_account_manager' => 'int(8) NULL default NULL',
      'shared_with' => 'text',
      'priority' => 'int(255)',
      'date_start' => 'date',
      'date_deadline' => 'date',
      'average_hourly_costs' => 'decimal(14, 4)',
      'budget' => 'decimal(14, 4)',
      'id_workflow' => 'int(8) NULL default NULL',
      'id_workflow_step' => 'int(8) NULL default NULL',
      'is_closed' => 'int(1)',
      'color' => 'char(10)',
      'online_documentation_folder' => 'varchar(255)',
      'notes' => 'text',
      'date_created' => 'datetime',
    ], ['id', 'id_deal', 'id_customer', 'id_contact', 'id_main_developer', 'id_project_manager', 'id_account_manager', 'priority', 'date_start', 'date_deadline', 'id_workflow', 'id_workflow_step', 'is_closed', 'date_created']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('projects');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('projects', 'id_deal', 'deals');
    $this->addForeignKey('projects', 'id_customer', 'customers');
    $this->addForeignKey('projects', 'id_contact', 'contacts');
    $this->addForeignKey('projects', 'id_main_developer', 'users');
    $this->addForeignKey('projects', 'id_project_manager', 'users');
    $this->addForeignKey('projects', 'id_account_manager', 'users');
    $this->addForeignKey('projects', 'id_workflow', 'workflows');
    $this->addForeignKey('projects', 'id_workflow_step', 'workflow_steps');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('projects', 'id_deal');
    $this->dropForeignKey('projects', 'id_customer');
    $this->dropForeignKey('projects', 'id_contact');
    $this->dropForeignKey('projects', 'id_main_developer');
    $this->dropForeignKey('projects', 'id_project_manager');
    $this->dropForeignKey('projects', 'id_account_manager');
    $this->dropForeignKey('projects', 'id_workflow');
    $this->dropForeignKey('projects', 'id_workflow_step');
  }
}