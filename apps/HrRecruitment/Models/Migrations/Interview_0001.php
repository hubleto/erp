<?php

namespace Hubleto\App\Community\HrRecruitment\Models\Migrations;

use Hubleto\Framework\Migration;

class Interview_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_interviews', [
      'id' => 'int(8) primary key auto_increment',
      'id_application' => 'int(8) NULL DEFAULT NULL',
      'id_interviewer' => 'int(8) NULL DEFAULT NULL',
      'date_start' => 'datetime',
      'date_end' => 'datetime',
      'location' => 'varchar(255)',
      'status' => 'varchar(255)',
      'feedback' => 'text',
    ], ['id_application', 'id_interviewer', 'date_start', 'status'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_interviews');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_interviews', 'id_application', 'hr_applications', name: 'fk__hr_interviews__id_application');
    $this->addForeignKey('hr_interviews', 'id_interviewer', 'users', name: 'fk__hr_interviews__id_interviewer');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_interviews', 'id_application', 'fk__hr_interviews__id_application');
    $this->dropForeignKey('hr_interviews', 'id_interviewer', 'fk__hr_interviews__id_interviewer');
  }
}