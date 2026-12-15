<?php

namespace Hubleto\App\Community\HrLeave\Models\Migrations;

use Hubleto\Framework\Migration;

class LeaveRequest_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_leave_requests', [
      'id' => 'int(8) primary key auto_increment',
      'id_user' => 'int(8) NULL DEFAULT NULL',
      'id_leave_type' => 'int(8) NULL DEFAULT NULL',
      'date_from' => 'date',
      'date_to' => 'date',
      'balance_year' => 'int(8)',
      'days_requested' => 'decimal(14,2)',
      'status' => 'varchar(255)',
      'id_approver' => 'int(8) NULL DEFAULT NULL',
      'date_decided' => 'date',
      'reason' => 'text',
      'id_workflow' => 'int(8) NULL DEFAULT NULL',
      'id_workflow_step' => 'int(8) NULL DEFAULT NULL',
    ], ['id_user', 'id_leave_type', 'date_from', 'date_to', 'balance_year', 'status', 'id_approver', 'id_workflow', 'id_workflow_step'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_leave_requests');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_leave_requests', 'id_user', 'users', name: 'fk__hr_leave_requests__id_user');
    $this->addForeignKey('hr_leave_requests', 'id_leave_type', 'hr_leave_types', name: 'fk__hr_leave_requests__id_leave_type');
    $this->addForeignKey('hr_leave_requests', 'id_approver', 'users', name: 'fk__hr_leave_requests__id_approver');
    $this->addForeignKey('hr_leave_requests', 'id_workflow', 'workflows', name: 'fk__hr_leave_requests__id_workflow');
    $this->addForeignKey('hr_leave_requests', 'id_workflow_step', 'workflow_steps', name: 'fk__hr_leave_requests__id_workflow_step');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_leave_requests', 'id_user', 'fk__hr_leave_requests__id_user');
    $this->dropForeignKey('hr_leave_requests', 'id_leave_type', 'fk__hr_leave_requests__id_leave_type');
    $this->dropForeignKey('hr_leave_requests', 'id_approver', 'fk__hr_leave_requests__id_approver');
    $this->dropForeignKey('hr_leave_requests', 'id_workflow', 'fk__hr_leave_requests__id_workflow');
    $this->dropForeignKey('hr_leave_requests', 'id_workflow_step', 'fk__hr_leave_requests__id_workflow_step');
  }
}