<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class Product_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('products');
    $this->createTable('products', [
      'id' => 'int(8) primary key auto_increment',
      'ean' => 'varchar(255)',
      'name' => 'varchar(255)',
      'id_group' => 'int(8) NULL default NULL',
      'id_category' => 'int(8) NULL default NULL',
      'type' => 'int(255)',
      'invoicing_policy' => 'int(255)',
      'is_on_sale' => 'int(1)',
      'image_1' => 'varchar(255)',
      'image_2' => 'varchar(255)',
      'image_3' => 'varchar(255)',
      'image_4' => 'varchar(255)',
      'image_5' => 'varchar(255)',
      'description' => 'text',
      'notes' => 'text',
      'sales_price' => 'decimal(14, 4)',
      'unit' => 'varchar(255)',
      'margin' => 'decimal(14, 4)',
      'vat' => 'decimal(14, 4)',
      'qr_code_data' => 'varchar(255)',
      'is_single_order_possible' => 'int(1)',
      'package_unit' => 'varchar(255)',
      'package_amount' => 'decimal(14, 4)',
      'package_length' => 'decimal(14, 4)',
      'package_width' => 'decimal(14, 4)',
      'package_height' => 'decimal(14, 4)',
      'package_volume' => 'decimal(14, 4)',
      'package_mass' => 'decimal(14, 4)',
      'package_discount' => 'decimal(14, 4)',
      'package_description' => 'text',
      'sale_ended' => 'date',
      'show_price' => 'int(1)',
      'price_after_reweight' => 'int(1)',
      'needs_reordering' => 'int(1)',
      'storage_rules' => 'text',
    ], ['id', 'id_group', 'id_category', 'type', 'invoicing_policy', 'is_on_sale', 'is_single_order_possible', 'sale_ended', 'show_price', 'price_after_reweight', 'needs_reordering']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('products');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('products', 'id_group', 'product_groups');
    $this->addForeignKey('products', 'id_category', 'product_categories');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('products', 'id_group');
    $this->dropForeignKey('products', 'id_category');
  }
}