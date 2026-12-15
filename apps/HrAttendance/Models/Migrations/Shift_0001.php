<?php

namespace Hubleto\App\Community\HrAttendance\Models\Migrations;

use Hubleto\Framework\Migration;

class Shift_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_shifts', [
      'id' => 'int(8) primary key auto_increment',
      'id_user' => 'int(8) NULL DEFAULT NULL',
      'date_start' => 'datetime',
      'date_end' => 'datetime',
      'location' => 'varchar(255)',
      'status' => 'varchar(255)',
    ], ['id_user', 'date_start', 'date_end', 'status'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_shifts');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_shifts', 'id_user', 'users', name: 'fk__hr_shifts__id_user');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_shifts', 'id_user', 'fk__hr_shifts__id_user');
  }
}