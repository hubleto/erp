<?php

namespace Hubleto\App\Community\Cashdesk\Models\Migrations;

use Hubleto\Framework\Migration;

class Receipt_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('cashdesk_receipts');
    $this->createTable('cashdesk_receipts', [
      'number' => 'varchar(255)',
      'id_company' => 'int(8) NULL default NULL',
      'id_cash_register' => 'int(8) NULL default NULL',
      'total_price_excl_vat' => 'decimal(14, 4)',
      'total_price_incl_vat' => 'decimal(14, 4)',
      'created' => 'datetime',
      'sent_to_cash_register' => 'datetime',
      'id' => 'int(8) primary key auto_increment',
    ], ['id_company', 'id_cash_register', 'created', 'sent_to_cash_register', 'id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('cashdesk_receipts');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('cashdesk_receipts', 'id_company', 'companies');
    $this->addForeignKey('cashdesk_receipts', 'id_cash_register', 'cashdesk_cash_registers');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('cashdesk_receipts', 'id_company');
    $this->dropForeignKey('cashdesk_receipts', 'id_cash_register');
  }
}