<?php

namespace Hubleto\App\Community\HrRecruitment\Models\Migrations;

use Hubleto\Framework\Migration;

class Application_0002 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->addColumn('hr_applications', 'id_workflow', 'int(8) NULL DEFAULT NULL', index: true);
    $this->addColumn('hr_applications', 'id_workflow_step', 'int(8) NULL DEFAULT NULL', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('hr_applications', 'id_workflow');
    $this->dropColumn('hr_applications', 'id_workflow_step');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_applications', 'id_workflow', 'workflows', name: 'fk__hr_applications__id_workflow');
    $this->addForeignKey('hr_applications', 'id_workflow_step', 'workflow_steps', name: 'fk__hr_applications__id_workflow_step');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_applications', 'id_workflow', 'fk__hr_applications__id_workflow');
    $this->dropForeignKey('hr_applications', 'id_workflow_step', 'fk__hr_applications__id_workflow_step');
  }
}