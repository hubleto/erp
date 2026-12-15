<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Item_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('orders_items');
    $this->createTable('orders_items', [
      'id' => 'int(8) primary key auto_increment',
      'id_order' => 'int(8) NULL default NULL',
      'title' => 'varchar(255)',
      'id_product' => 'int(8) NULL default NULL',
      'unit_price' => 'decimal(14, 4)',
      'amount' => 'decimal(14, 4)',
      'discount' => 'decimal(14, 4)',
      'vat' => 'decimal(14, 4)',
      'price_excl_vat' => 'decimal(14, 4)',
      'price_incl_vat' => 'decimal(14, 4)',
      'date_due' => 'date',
      'notes' => 'text',
      'id_invoice_item' => 'int(8) NULL default NULL',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
      'position' => 'int(255)',
    ], ['id', 'id_order', 'id_product', 'date_due', 'id_invoice_item', 'id_owner', 'id_manager', 'position']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('orders_items');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('orders_items', 'id_order', 'orders');
    $this->addForeignKey('orders_items', 'id_product', 'products');
    $this->addForeignKey('orders_items', 'id_invoice_item', 'invoice_items');
    $this->addForeignKey('orders_items', 'id_owner', 'users');
    $this->addForeignKey('orders_items', 'id_manager', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('orders_items', 'id_order');
    $this->dropForeignKey('orders_items', 'id_product');
    $this->dropForeignKey('orders_items', 'id_invoice_item');
    $this->dropForeignKey('orders_items', 'id_owner');
    $this->dropForeignKey('orders_items', 'id_manager');
  }
}