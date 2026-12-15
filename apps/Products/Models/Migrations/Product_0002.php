<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class Product_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('products', 'id_unit', 'int(8) NULL DEFAULT NULL', index: true, after: 'unit');
  }

  public function downgradeSchema(): void
  {
    $this->dropIndex('products', 'id_unit');
    $this->dropColumn('products', 'id_unit');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('products', 'id_unit', 'product_units', name: 'fk_products_id_unit');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('products', 'id_unit', 'fk_products_id_unit');
  }
}
