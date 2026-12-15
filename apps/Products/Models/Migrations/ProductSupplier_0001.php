<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class ProductSupplier_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('products_suppliers');
    $this->createTable('products_suppliers', [
      'id' => 'int(8) primary key auto_increment',
      'id_product' => 'int(8) NULL default NULL',
      'id_supplier' => 'int(8) NULL default NULL',
      'supplier_product_name' => 'text',
      'supplier_product_code' => 'text',
      'purchase_price' => 'decimal(14, 4)',
      'notes' => 'text',
      'delivery_time' => 'int(255)',
    ], ['id', 'id_product', 'id_supplier', 'delivery_time']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('products_suppliers');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('products_suppliers', 'id_product', 'products');
    $this->addForeignKey('products_suppliers', 'id_supplier', 'suppliers');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('products_suppliers', 'id_product');
    $this->dropForeignKey('products_suppliers', 'id_supplier');
  }
}