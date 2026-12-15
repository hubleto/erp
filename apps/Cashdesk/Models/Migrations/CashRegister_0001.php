<?php

namespace Hubleto\App\Community\Cashdesk\Models\Migrations;

use Hubleto\Framework\Migration;

class CashRegister_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('cashdesk_cash_registers');
    $this->createTable('cashdesk_cash_registers', [
      'id_company' => 'int(8) NULL default NULL',
      'id_shop' => 'int(8) NULL default NULL',
      'identifier' => 'varchar(255)',
      'description' => 'varchar(255)',
      'id' => 'int(8) primary key auto_increment',
    ], ['id_company', 'id_shop', 'id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('cashdesk_cash_registers');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('cashdesk_cash_registers', 'id_company', 'companies');
    $this->addForeignKey('cashdesk_cash_registers', 'id_shop', 'shops');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('cashdesk_cash_registers', 'id_company');
    $this->dropForeignKey('cashdesk_cash_registers', 'id_shop');
  }
}