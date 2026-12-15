<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Order_0005 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('orders', 'date_next_invoice_expected', 'date', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('orders', 'date_next_invoice_expected');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}