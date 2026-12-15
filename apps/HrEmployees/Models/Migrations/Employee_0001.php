<?php

namespace Hubleto\App\Community\HrEmployees\Models\Migrations;

use Hubleto\Framework\Migration;

class Employee_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_employees', [
      'id' => 'int(8) primary key auto_increment',
      'id_user' => 'int(8) NULL DEFAULT NULL',
      'employee_number' => 'varchar(255)',
      'first_name' => 'varchar(255)',
      'family_name' => 'varchar(255)',
      'job_title' => 'varchar(255)',
      'id_team' => 'int(8) NULL DEFAULT NULL',
      'id_manager' => 'int(8) NULL DEFAULT NULL',
      'employment_type' => 'varchar(255)',
      'employment_status' => 'varchar(255)',
      'date_hired' => 'date',
      'date_ended' => 'date',
      'work_location' => 'varchar(255)',
      'notes' => 'text',
      'id_workflow' => 'int(8) NULL DEFAULT NULL',
      'id_workflow_step' => 'int(8) NULL DEFAULT NULL',
      'id_employment_type' => 'int(8) NULL DEFAULT NULL',
      'id_employment_status' => 'int(8) NULL DEFAULT NULL',
      'id_work_location' => 'int(8) NULL DEFAULT NULL',
    ], ['id_user', 'employee_number', 'id_team', 'id_manager', 'employment_status', 'date_hired', 'id_workflow', 'id_workflow_step', 'id_employment_type', 'id_employment_status', 'id_work_location'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_employees');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_employees', 'id_user', 'users', name: 'fk__hr_employees__id_user');
    $this->addForeignKey('hr_employees', 'id_team', 'teams', name: 'fk__hr_employees__id_team');
    $this->addForeignKey('hr_employees', 'id_manager', 'users', name: 'fk__hr_employees__id_manager');
    $this->addForeignKey('hr_employees', 'id_workflow', 'workflows', name: 'fk__hr_employees__id_workflow');
    $this->addForeignKey('hr_employees', 'id_workflow_step', 'workflow_steps', name: 'fk__hr_employees__id_workflow_step');
    $this->addForeignKey('hr_employees', 'id_employment_type', 'hr_employment_types', name: 'fk__hr_employees__id_employment_type');
    $this->addForeignKey('hr_employees', 'id_employment_status', 'hr_employment_statuses', name: 'fk__hr_employees__id_employment_status');
    $this->addForeignKey('hr_employees', 'id_work_location', 'hr_work_locations', name: 'fk__hr_employees__id_work_location');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_employees', 'id_user', 'fk__hr_employees__id_user');
    $this->dropForeignKey('hr_employees', 'id_team', 'fk__hr_employees__id_team');
    $this->dropForeignKey('hr_employees', 'id_manager', 'fk__hr_employees__id_manager');
    $this->dropForeignKey('hr_employees', 'id_workflow', 'fk__hr_employees__id_workflow');
    $this->dropForeignKey('hr_employees', 'id_workflow_step', 'fk__hr_employees__id_workflow_step');
    $this->dropForeignKey('hr_employees', 'id_employment_type', 'fk__hr_employees__id_employment_type');
    $this->dropForeignKey('hr_employees', 'id_employment_status', 'fk__hr_employees__id_employment_status');
    $this->dropForeignKey('hr_employees', 'id_work_location', 'fk__hr_employees__id_work_location');
  }
}