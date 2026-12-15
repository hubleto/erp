<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

class VatRate_0001 extends \Hubleto\Framework\Migration
{
  public function upgradeSchema(): void
  {
    $this->dropTable('vat_rates');
    $this->createTable('vat_rates', [
      'id' => 'int(8) primary key auto_increment',
      'code' => 'varchar(255)',
      'name' => 'varchar(255)',
      'percent' => 'decimal(14, 2)',
      'type' => 'int(255)',
      'id_country' => 'int(8) NULL default NULL',
      'valid_from' => 'date',
      'valid_to' => 'date',
      'is_default' => 'int(1)',
      'note' => 'text',
    ], ['id', 'type', 'id_country', 'valid_from', 'valid_to', 'is_default']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('vat_rates');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('vat_rates', 'id_country', 'countries', onDelete: 'SET NULL', name: 'fk_96ff288a77ae10bee2c85ff1cd0fe706');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('vat_rates', 'id_country', 'fk_96ff288a77ae10bee2c85ff1cd0fe706');
  }
}
