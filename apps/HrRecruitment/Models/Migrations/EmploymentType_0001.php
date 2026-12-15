<?php

namespace Hubleto\App\Community\HrRecruitment\Models\Migrations;

use Hubleto\Framework\Migration;

class EmploymentType_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_recruitment_employment_types', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255) NOT NULL',
      'description' => 'text',
    ], ['name'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_recruitment_employment_types');
  }

  public function upgradeForeignKeys(): void {}

  public function downgradeForeignKeys(): void {}
}