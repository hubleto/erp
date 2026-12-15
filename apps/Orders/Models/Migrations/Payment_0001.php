<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Payment_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('orders_payments');
    $this->createTable('orders_payments', [
      'id' => 'int(8) primary key auto_increment',
      'id_order' => 'int(8) NULL default NULL',
      'title' => 'varchar(255)',
      'date_due' => 'date',
      'unit_price' => 'decimal(14, 4)',
      'amount' => 'decimal(14, 4)',
      'discount' => 'decimal(14, 4)',
      'vat' => 'decimal(14, 4)',
      'notes' => 'text',
      'id_invoice_item' => 'int(8) NULL default NULL',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
    ], ['id', 'id_order', 'date_due', 'id_invoice_item', 'id_owner', 'id_manager']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('orders_payments');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('orders_payments', 'id_order', 'orders');
    $this->addForeignKey('orders_payments', 'id_invoice_item', 'invoice_items');
    $this->addForeignKey('orders_payments', 'id_owner', 'users');
    $this->addForeignKey('orders_payments', 'id_manager', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('orders_payments', 'id_order');
    $this->dropForeignKey('orders_payments', 'id_invoice_item');
    $this->dropForeignKey('orders_payments', 'id_owner');
    $this->dropForeignKey('orders_payments', 'id_manager');
  }
}