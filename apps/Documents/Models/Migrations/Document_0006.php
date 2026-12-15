<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Document_0006 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('documents', 'id_workflow', 'int(8)', index: true);

    $this->addColumn('documents', 'id_workflow_step', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('documents', 'id_workflow');
    $this->dropColumn('documents', 'id_workflow_step');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('documents', 'id_workflow', 'workflows', name: 'fk__documents__id_workflow');
    $this->addForeignKey('documents', 'id_workflow_step', 'workflow_steps', name: 'fk__documents__id_workflow_step');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('documents', 'id_workflow', 'fk__documents__id_workflow');
    $this->dropForeignKey('documents', 'id_workflow_step', 'fk__documents__id_workflow_step');
  }
}