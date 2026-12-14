<?php

namespace Hubleto\App\Community\Invoices\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Invoices: the flag is_readonly (set e.g. when the invoice is posted to the ledger).
 */
class Invoice_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute('alter table `invoices` add `is_readonly` tinyint(1) NOT NULL default 0');
  }

  public function downgradeSchema(): void
  {
    $this->db->execute('alter table `invoices` drop `is_readonly`');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
