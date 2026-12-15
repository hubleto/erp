<?php

namespace Hubleto\App\Community\Invoices\Models\Migrations;

use Hubleto\Framework\Migration;

class Item_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('invoice_items', 'date_delivery', 'date', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('invoice_items', 'date_delivery');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}