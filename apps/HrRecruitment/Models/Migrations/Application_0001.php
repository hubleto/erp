<?php

namespace Hubleto\App\Community\HrRecruitment\Models\Migrations;

use Hubleto\Framework\Migration;

class Application_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_applications', [
      'id' => 'int(8) primary key auto_increment',
      'id_job_opening' => 'int(8) NULL DEFAULT NULL',
      'id_candidate' => 'int(8) NULL DEFAULT NULL',
      'stage' => 'varchar(255)',
      'status' => 'varchar(255)',
      'date_applied' => 'date',
      'date_decided' => 'date',
      'notes' => 'text',
    ], ['id_job_opening', 'id_candidate', 'stage', 'status', 'date_applied'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_applications');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_applications', 'id_job_opening', 'hr_job_openings', name: 'fk__hr_applications__id_job_opening');
    $this->addForeignKey('hr_applications', 'id_candidate', 'hr_candidates', name: 'fk__hr_applications__id_candidate');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_applications', 'id_job_opening', 'fk__hr_applications__id_job_opening');
    $this->dropForeignKey('hr_applications', 'id_candidate', 'fk__hr_applications__id_candidate');
  }
}