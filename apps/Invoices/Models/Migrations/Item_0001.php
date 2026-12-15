<?php

namespace Hubleto\App\Community\Invoices\Models\Migrations;

use Hubleto\Framework\Migration;

class Item_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('invoice_items');
    $this->createTable('invoice_items', [
      'id' => 'int(8) primary key auto_increment',
      'id_invoice' => 'int(8) NULL default NULL',
      'id_customer' => 'int(8) NULL default NULL',
      'id_order' => 'int(8) NULL default NULL',
      'id_order_item' => 'int(8) NULL default NULL',
      'item' => 'varchar(255)',
      'unit_price' => 'decimal(14, 4)',
      'amount' => 'decimal(14, 4)',
      'discount' => 'decimal(14, 4)',
      'vat' => 'decimal(14, 4)',
      'price_excl_vat' => 'decimal(14, 4)',
      'price_vat' => 'decimal(14, 4)',
      'price_incl_vat' => 'decimal(14, 4)',
    ], ['id', 'id_invoice', 'id_customer', 'id_order', 'id_order_item']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('invoice_items');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('invoice_items', 'id_invoice', 'invoices');
    $this->addForeignKey('invoice_items', 'id_customer', 'customers');
    $this->addForeignKey('invoice_items', 'id_order', 'orders');
    $this->addForeignKey('invoice_items', 'id_order_item', 'orders_items');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('invoice_items', 'id_invoice');
    $this->dropForeignKey('invoice_items', 'id_customer');
    $this->dropForeignKey('invoice_items', 'id_order');
    $this->dropForeignKey('invoice_items', 'id_order_item');
  }
}