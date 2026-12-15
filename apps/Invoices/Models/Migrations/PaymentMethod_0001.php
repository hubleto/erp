<?php

namespace Hubleto\App\Community\Invoices\Models\Migrations;

use Hubleto\Framework\Migration;

class PaymentMethod_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('invoice_payment_methods');
    $this->createTable('invoice_payment_methods', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('invoice_payment_methods');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}