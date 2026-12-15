<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class ProductPackaging_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('product_packagings');
    $this->createTable('product_packagings', [
      'id' => 'int(8) primary key auto_increment',
      'id_product' => 'int(8) NULL default NULL',
      'id_unit' => 'int(8) NULL default NULL',
      'qty_per_lower' => 'decimal(14, 4)',
      'sort' => 'int(8)',
    ], ['id', 'id_product', 'id_unit']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('product_packagings');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('product_packagings', 'id_product', 'products', name: 'fk_product_packagings_id_product');
    $this->addForeignKey('product_packagings', 'id_unit', 'product_units', name: 'fk_product_packagings_id_unit');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('product_packagings', 'id_product', 'fk_product_packagings_id_product');
    $this->dropForeignKey('product_packagings', 'id_unit', 'fk_product_packagings_id_unit');
  }
}
