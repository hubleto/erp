<?php

namespace Hubleto\App\Community\PriceLists\Models\Migrations;

class Rule_0001 extends \Hubleto\Framework\Migration
{
  public function upgradeSchema(): void
  {
    $this->dropTable('price_lists_rules');
    $this->createTable('price_lists_rules', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'id_price_list' => 'int(8) NULL default NULL',
      'kind' => 'int(255)',
      'value' => 'decimal(14, 4)',
      'id_product' => 'int(8) NULL default NULL',
      'id_category' => 'int(8) NULL default NULL',
      'id_group' => 'int(8) NULL default NULL',
      'id_customer' => 'int(8) NULL default NULL',
      'id_customer_tag' => 'int(8) NULL default NULL',
      'min_qty' => 'decimal(14, 4)',
      'max_qty' => 'decimal(14, 4)',
      'min_amount' => 'decimal(14, 4)',
      'max_amount' => 'decimal(14, 4)',
      'valid_from' => 'date',
      'valid_to' => 'date',
      'priority' => 'int(255)',
      'is_stackable' => 'int(1)',
      'is_active' => 'int(1)',
      'note' => 'text',
    ], ['id', 'id_price_list', 'kind', 'id_product', 'id_category', 'id_group', 'id_customer', 'id_customer_tag', 'valid_from', 'valid_to', 'priority', 'is_stackable', 'is_active']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('price_lists_rules');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('price_lists_rules', 'id_price_list', 'price_lists', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_rules', 'id_product', 'products', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_rules', 'id_category', 'product_categories', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_rules', 'id_group', 'product_groups', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_rules', 'id_customer', 'customers', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_rules', 'id_customer_tag', 'customer_tags', onDelete: 'CASCADE');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('price_lists_rules', 'id_price_list');
    $this->dropForeignKey('price_lists_rules', 'id_product');
    $this->dropForeignKey('price_lists_rules', 'id_category');
    $this->dropForeignKey('price_lists_rules', 'id_group');
    $this->dropForeignKey('price_lists_rules', 'id_customer');
    $this->dropForeignKey('price_lists_rules', 'id_customer_tag');
  }
}
