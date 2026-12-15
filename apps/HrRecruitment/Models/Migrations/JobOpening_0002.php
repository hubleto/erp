<?php

namespace Hubleto\App\Community\HrRecruitment\Models\Migrations;

use Hubleto\Framework\Migration;

class JobOpening_0002 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->changeColumn('hr_job_openings', 'employment_type', 'employment_type_legacy', 'varchar(255) NULL DEFAULT NULL');
    $this->changeColumn('hr_job_openings', 'location', 'location_legacy', 'varchar(255) NULL DEFAULT NULL');
    $this->addColumn('hr_job_openings', 'id_employment_type', 'int(8) NULL DEFAULT NULL', index: true);
    $this->addColumn('hr_job_openings', 'id_work_location', 'int(8) NULL DEFAULT NULL', index: true);

    $this->db->execute('INSERT INTO `hr_recruitment_employment_types` (`name`)
      SELECT DISTINCT j.`employment_type_legacy` FROM `hr_job_openings` j
      WHERE j.`employment_type_legacy` IS NOT NULL AND j.`employment_type_legacy` <> \'\'
      AND NOT EXISTS (SELECT 1 FROM `hr_recruitment_employment_types` t WHERE t.`name` = j.`employment_type_legacy`)');
    $this->db->execute('INSERT INTO `hr_recruitment_work_locations` (`name`)
      SELECT DISTINCT j.`location_legacy` FROM `hr_job_openings` j
      WHERE j.`location_legacy` IS NOT NULL AND j.`location_legacy` <> \'\'
      AND NOT EXISTS (SELECT 1 FROM `hr_recruitment_work_locations` l WHERE l.`name` = j.`location_legacy`)');

    $this->db->execute('UPDATE `hr_job_openings` j JOIN `hr_recruitment_employment_types` t ON t.`name` = j.`employment_type_legacy` SET j.`id_employment_type` = t.`id`');
    $this->db->execute('UPDATE `hr_job_openings` j JOIN `hr_recruitment_work_locations` l ON l.`name` = j.`location_legacy` SET j.`id_work_location` = l.`id`');

    $this->dropColumn('hr_job_openings', 'employment_type_legacy');
    $this->dropColumn('hr_job_openings', 'location_legacy');
  }

  public function downgradeSchema(): void
  {
    $this->addColumn('hr_job_openings', 'employment_type_legacy', 'varchar(255) NULL DEFAULT NULL');
    $this->addColumn('hr_job_openings', 'location_legacy', 'varchar(255) NULL DEFAULT NULL');
    $this->db->execute('UPDATE `hr_job_openings` j LEFT JOIN `hr_recruitment_employment_types` t ON t.`id` = j.`id_employment_type` SET j.`employment_type_legacy` = t.`name`');
    $this->db->execute('UPDATE `hr_job_openings` j LEFT JOIN `hr_recruitment_work_locations` l ON l.`id` = j.`id_work_location` SET j.`location_legacy` = l.`name`');
    $this->dropColumn('hr_job_openings', 'id_employment_type');
    $this->dropColumn('hr_job_openings', 'id_work_location');
    $this->changeColumn('hr_job_openings', 'employment_type_legacy', 'employment_type', 'varchar(255) NULL DEFAULT NULL');
    $this->changeColumn('hr_job_openings', 'location_legacy', 'location', 'varchar(255) NULL DEFAULT NULL');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_job_openings', 'id_employment_type', 'hr_recruitment_employment_types', name: 'fk__hr_job_openings__id_employment_type');
    $this->addForeignKey('hr_job_openings', 'id_work_location', 'hr_recruitment_work_locations', name: 'fk__hr_job_openings__id_work_location');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_job_openings', 'id_employment_type', 'fk__hr_job_openings__id_employment_type');
    $this->dropForeignKey('hr_job_openings', 'id_work_location', 'fk__hr_job_openings__id_work_location');
  }
}