<?php

namespace Hubleto\App\Community\HrEmployees\Models\Migrations;

use Hubleto\Framework\Migration;

class EmploymentStatus_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_employment_statuses', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255) NOT NULL',
      'description' => 'text',
    ], ['name'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_employment_statuses');
  }

  public function upgradeForeignKeys(): void {}

  public function downgradeForeignKeys(): void {}
}