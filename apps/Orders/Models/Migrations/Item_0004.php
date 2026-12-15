<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Item_0004 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('orders_items', 'is_chargeable', 'int(1)', index: true);
    $this->db->execute('update `orders_items` set `is_chargeable` = 1');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('orders_items', 'is_chargeable');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}