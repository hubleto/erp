<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Item_0005 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('orders_items', 'date_delivery', 'date', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('orders_items', 'date_delivery');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}