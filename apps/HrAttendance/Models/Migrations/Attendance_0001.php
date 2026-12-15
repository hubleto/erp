<?php

namespace Hubleto\App\Community\HrAttendance\Models\Migrations;

use Hubleto\Framework\Migration;

class Attendance_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_attendance_records', [
      'id' => 'int(8) primary key auto_increment',
      'id_user' => 'int(8) NULL DEFAULT NULL',
      'date_worked' => 'date',
      'time_in' => 'time',
      'time_out' => 'time',
      'break_minutes' => 'decimal(14,2)',
      'is_approved' => 'int(1)',
      'notes' => 'text',
      'id_shift' => 'int(8) NULL DEFAULT NULL',
      'id_workflow' => 'int(8) NULL DEFAULT NULL',
      'id_workflow_step' => 'int(8) NULL DEFAULT NULL',
    ], ['id_user', 'date_worked', 'is_approved', 'id_shift', 'id_workflow', 'id_workflow_step'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_attendance_records');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_attendance_records', 'id_user', 'users', name: 'fk__hr_attendance_records__id_user');
    $this->addForeignKey('hr_attendance_records', 'id_shift', 'hr_shifts', name: 'fk__hr_attendance_records__id_shift');
    $this->addForeignKey('hr_attendance_records', 'id_workflow', 'workflows', name: 'fk__hr_attendance_records__id_workflow');
    $this->addForeignKey('hr_attendance_records', 'id_workflow_step', 'workflow_steps', name: 'fk__hr_attendance_records__id_workflow_step');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_attendance_records', 'id_user', 'fk__hr_attendance_records__id_user');
    $this->dropForeignKey('hr_attendance_records', 'id_shift', 'fk__hr_attendance_records__id_shift');
    $this->dropForeignKey('hr_attendance_records', 'id_workflow', 'fk__hr_attendance_records__id_workflow');
    $this->dropForeignKey('hr_attendance_records', 'id_workflow_step', 'fk__hr_attendance_records__id_workflow_step');
  }
}