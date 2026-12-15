<?php

namespace Hubleto\App\Community\PriceLists\Models\Migrations;

class History_0001 extends \Hubleto\Framework\Migration
{
  public function upgradeSchema(): void
  {
    $this->dropTable('price_lists_history');
    $this->createTable('price_lists_history', [
      'id' => 'int(8) primary key auto_increment',
      'id_price_list' => 'int(8) NULL default NULL',
      'id_item' => 'int(8) NULL default NULL',
      'id_product' => 'int(8) NULL default NULL',
      'event_type' => 'int(255)',
      'old_value' => 'decimal(14, 4)',
      'new_value' => 'decimal(14, 4)',
      'short_description' => 'varchar(255)',
      'date_time' => 'datetime',
      'id_user' => 'int(8) NULL default NULL',
      'source' => 'varchar(255)',
    ], ['id', 'id_price_list', 'id_item', 'id_product', 'event_type', 'date_time', 'id_user']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('price_lists_history');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('price_lists_history', 'id_price_list', 'price_lists', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_history', 'id_item', 'price_lists_items', onDelete: 'SET NULL');
    $this->addForeignKey('price_lists_history', 'id_product', 'products', onDelete: 'SET NULL');
    $this->addForeignKey('price_lists_history', 'id_user', 'users', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('price_lists_history', 'id_price_list');
    $this->dropForeignKey('price_lists_history', 'id_item');
    $this->dropForeignKey('price_lists_history', 'id_product');
    $this->dropForeignKey('price_lists_history', 'id_user');
  }
}
