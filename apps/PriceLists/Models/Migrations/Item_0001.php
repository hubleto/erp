<?php

namespace Hubleto\App\Community\PriceLists\Models\Migrations;

class Item_0001 extends \Hubleto\Framework\Migration
{
  public function upgradeSchema(): void
  {
    $this->dropTable('price_lists_items');
    $this->createTable('price_lists_items', [
      'id' => 'int(8) primary key auto_increment',
      'id_price_list' => 'int(8) NULL default NULL',
      'id_product' => 'int(8) NULL default NULL',
      'id_category' => 'int(8) NULL default NULL',
      'id_group' => 'int(8) NULL default NULL',
      'id_unit' => 'int(8) NULL default NULL',
      'id_supplier' => 'int(8) NULL default NULL',
      'supplier_product_code' => 'varchar(255)',
      'id_vat_rate' => 'int(8) NULL default NULL',
      'min_qty' => 'decimal(14, 4)',
      'max_qty' => 'decimal(14, 4)',
      'valid_from' => 'date',
      'valid_to' => 'date',
      'method' => 'int(255)',
      'base' => 'int(255)',
      'id_base_price_list' => 'int(8) NULL default NULL',
      'value' => 'decimal(14, 4)',
      'extra_fee' => 'decimal(14, 4)',
      'min_margin_percent' => 'decimal(14, 4)',
      'min_price' => 'decimal(14, 4)',
      'max_price' => 'decimal(14, 4)',
      'priority' => 'int(255)',
      'is_active' => 'int(1)',
      'note' => 'text',
    ], ['id', 'id_price_list', 'id_product', 'id_category', 'id_group', 'id_unit', 'id_supplier', 'id_vat_rate', 'valid_from', 'valid_to', 'method', 'base', 'id_base_price_list', 'priority', 'is_active']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('price_lists_items');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('price_lists_items', 'id_price_list', 'price_lists', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_items', 'id_product', 'products', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_items', 'id_category', 'product_categories', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_items', 'id_group', 'product_groups', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_items', 'id_unit', 'product_units', onDelete: 'SET NULL');
    $this->addForeignKey('price_lists_items', 'id_supplier', 'suppliers', onDelete: 'SET NULL');
    $this->addForeignKey('price_lists_items', 'id_vat_rate', 'price_lists_vat_rates', onDelete: 'SET NULL');
    $this->addForeignKey('price_lists_items', 'id_base_price_list', 'price_lists', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('price_lists_items', 'id_price_list');
    $this->dropForeignKey('price_lists_items', 'id_product');
    $this->dropForeignKey('price_lists_items', 'id_category');
    $this->dropForeignKey('price_lists_items', 'id_group');
    $this->dropForeignKey('price_lists_items', 'id_unit');
    $this->dropForeignKey('price_lists_items', 'id_supplier');
    $this->dropForeignKey('price_lists_items', 'id_vat_rate');
    $this->dropForeignKey('price_lists_items', 'id_base_price_list');
  }
}
