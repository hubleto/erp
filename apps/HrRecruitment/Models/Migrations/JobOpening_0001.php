<?php

namespace Hubleto\App\Community\HrRecruitment\Models\Migrations;

use Hubleto\Framework\Migration;

class JobOpening_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_job_openings', [
      'id' => 'int(8) primary key auto_increment',
      'title' => 'varchar(255)',
      'department' => 'varchar(255)',
      'location' => 'varchar(255)',
      'employment_type' => 'varchar(255)',
      'status' => 'varchar(255)',
      'positions' => 'int(8)',
      'date_opened' => 'date',
      'date_closed' => 'date',
      'id_hiring_manager' => 'int(8) NULL DEFAULT NULL',
      'description' => 'text',
    ], ['status', 'date_opened', 'id_hiring_manager'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_job_openings');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_job_openings', 'id_hiring_manager', 'users', name: 'fk__hr_job_openings__id_hiring_manager');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_job_openings', 'id_hiring_manager', 'fk__hr_job_openings__id_hiring_manager');
  }
}