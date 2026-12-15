<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class Product_0005 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('products', 'is_lot_tracked', 'int(1) NULL DEFAULT 0');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('products', 'is_lot_tracked');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
