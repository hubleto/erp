<?php

namespace Hubleto\App\Community\HrLeave\Models\Migrations;

use Hubleto\Framework\Migration;

class Leave_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_leaves', [
      'id' => 'int(8) primary key auto_increment',
      'id_user' => 'int(8) NULL DEFAULT NULL',
      'id_leave_type' => 'int(8) NULL DEFAULT NULL',
      'year' => 'int(8)',
      'days_entitled' => 'decimal(14,2)',
      'days_carried_over' => 'decimal(14,2)',
    ], ['id_user', 'id_leave_type', 'year'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_leaves');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_leaves', 'id_user', 'users', name: 'fk__hr_leaves__id_user');
    $this->addForeignKey('hr_leaves', 'id_leave_type', 'hr_leave_types', name: 'fk__hr_leaves__id_leave_type');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_leaves', 'id_user', 'fk__hr_leaves__id_user');
    $this->dropForeignKey('hr_leaves', 'id_leave_type', 'fk__hr_leaves__id_leave_type');
  }
}