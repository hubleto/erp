<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class Unit_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropIndex('product_units', 'category');
    $this->dropColumn('product_units', 'category');
  }

  public function downgradeSchema(): void
  {
    $this->addColumn('product_units', 'category', 'int(255) NULL DEFAULT NULL', index: true);
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
