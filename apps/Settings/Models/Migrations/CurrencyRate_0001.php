<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

class CurrencyRate_0001 extends \Hubleto\Framework\Migration
{
  public function upgradeSchema(): void
  {
    $this->dropTable('currency_rates');
    $this->createTable('currency_rates', [
      'id' => 'int(8) primary key auto_increment',
      'id_currency' => 'int(8) NULL default NULL',
      'rate_to_default' => 'decimal(14, 8)',
      'valid_from' => 'date',
      'source' => 'varchar(255)',
    ], ['id', 'id_currency', 'valid_from']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('currency_rates');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('currency_rates', 'id_currency', 'currencies', onDelete: 'CASCADE', name: 'fk_017d25ff2e716aeedb14a2b15ee32d40');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('currency_rates', 'id_currency', 'fk_017d25ff2e716aeedb14a2b15ee32d40');
  }
}
