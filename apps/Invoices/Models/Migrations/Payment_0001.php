<?php

namespace Hubleto\App\Community\Invoices\Models\Migrations;

use Hubleto\Framework\Migration;

class Payment_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('invoice_payments');
    $this->createTable('invoice_payments', [
      'id' => 'int(8) primary key auto_increment',
      'id_invoice' => 'int(8) NULL default NULL',
      'date_payment' => 'date',
      'amount' => 'decimal(14, 4)',
      'is_advance_payment' => 'int(1)',
    ], ['id', 'id_invoice', 'date_payment', 'is_advance_payment']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('invoice_payments');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('invoice_payments', 'id_invoice', 'invoices');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('invoice_payments', 'id_invoice');
  }
}