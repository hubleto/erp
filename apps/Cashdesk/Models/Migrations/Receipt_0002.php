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
    $this->db->execute('alter table `cashdesk_receipts`
      add `id_workflow` int(8) NULL default NULL,
      add `id_workflow_step` int(8) NULL default NULL,
      add index `id_workflow` (`id_workflow`),
      add index `id_workflow_step` (`id_workflow_step`)
    ');
  }

  public function downgradeSchema(): void
  {
    $this->db->execute('alter table `cashdesk_receipts` drop `id_workflow`, drop `id_workflow_step`');
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute('ALTER TABLE `cashdesk_receipts`
      ADD CONSTRAINT `fk_cashdesk_receipts_id_workflow` FOREIGN KEY (`id_workflow`) REFERENCES `workflows` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
      ADD CONSTRAINT `fk_cashdesk_receipts_id_workflow_step` FOREIGN KEY (`id_workflow_step`) REFERENCES `workflow_steps` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;');
  }

  public function downgradeForeignKeys(): void
  {
    $this->db->execute('ALTER TABLE `cashdesk_receipts`
      DROP FOREIGN KEY `fk_cashdesk_receipts_id_workflow`,
      DROP FOREIGN KEY `fk_cashdesk_receipts_id_workflow_step`;');
  }
}
