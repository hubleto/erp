<?php

namespace Hubleto\App\Community\Cashdesk\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Receipts: workflow and workflow step (group 'receipts', e.g. the step tagged 'receipt-closed').
 */
class Receipt_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('cashdesk_receipts', 'id_workflow', 'int(8) NULL default NULL', index: true);
    $this->addColumn('cashdesk_receipts', 'id_workflow_step', 'int(8) NULL default NULL', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('cashdesk_receipts', 'id_workflow');
    $this->dropColumn('cashdesk_receipts', 'id_workflow_step');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('cashdesk_receipts', 'id_workflow', 'workflows', name: 'fk_cashdesk_receipts_id_workflow');
    $this->addForeignKey('cashdesk_receipts', 'id_workflow_step', 'workflow_steps', name: 'fk_cashdesk_receipts_id_workflow_step');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('cashdesk_receipts', 'id_workflow', 'fk_cashdesk_receipts_id_workflow');
    $this->dropForeignKey('cashdesk_receipts', 'id_workflow_step', 'fk_cashdesk_receipts_id_workflow_step');
  }
}
