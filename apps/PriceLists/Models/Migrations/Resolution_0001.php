<?php

namespace Hubleto\App\Community\PriceLists\Models\Migrations;

class Resolution_0001 extends \Hubleto\Framework\Migration
{
  public function upgradeSchema(): void
  {
    $this->dropTable('price_lists_resolutions');
    $this->createTable('price_lists_resolutions', [
      'id' => 'int(8) primary key auto_increment',
      'model' => 'varchar(255)',
      'record_id' => 'int(255)',
      'parent_model' => 'varchar(255)',
      'parent_record_id' => 'int(255)',
      'id_price_list' => 'int(8) NULL default NULL',
      'id_item' => 'int(8) NULL default NULL',
      'id_product' => 'int(8) NULL default NULL',
      'qty' => 'decimal(14, 4)',
      'base_price' => 'decimal(14, 4)',
      'unit_price' => 'decimal(14, 4)',
      'discount_percent' => 'decimal(14, 4)',
      'item_unit_price' => 'decimal(14, 4)',
      'deviates' => 'int(1)',
      'trace' => 'text',
      'date_time' => 'datetime',
    ], ['id', 'record_id', 'parent_record_id', 'id_price_list', 'id_item', 'id_product', 'deviates', 'date_time']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('price_lists_resolutions');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('price_lists_resolutions', 'id_price_list', 'price_lists', onDelete: 'SET NULL');
    $this->addForeignKey('price_lists_resolutions', 'id_item', 'price_lists_items', onDelete: 'SET NULL');
    $this->addForeignKey('price_lists_resolutions', 'id_product', 'products', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('price_lists_resolutions', 'id_price_list');
    $this->dropForeignKey('price_lists_resolutions', 'id_item');
    $this->dropForeignKey('price_lists_resolutions', 'id_product');
  }
}
