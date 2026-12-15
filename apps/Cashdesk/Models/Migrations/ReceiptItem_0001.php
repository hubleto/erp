<?php

namespace Hubleto\App\Community\Cashdesk\Models\Migrations;

use Hubleto\Framework\Migration;

class ReceiptItem_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('cashdesk_receipts_items');
    $this->createTable('cashdesk_receipts_items', [
      'id' => 'int(8) primary key auto_increment',
      'id_receipt' => 'int(8) NULL default NULL',
      'id_product' => 'int(8) NULL default NULL',
      'vat_percent' => 'decimal(14, 4)',
      'unit_price_excl_vat' => 'decimal(14, 4)',
      'unit_vat' => 'decimal(14, 4)',
      'unit_price_incl_vat' => 'decimal(14, 4)',
      'amount' => 'decimal(14, 4)',
      'total_price_excl_vat' => 'decimal(14, 4)',
      'total_vat' => 'decimal(14, 4)',
      'total_price_incl_vat' => 'decimal(14, 4)',
    ], ['id', 'id_receipt', 'id_product']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('cashdesk_receipts_items');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('cashdesk_receipts_items', 'id_receipt', 'cashdesk_receipts');
    $this->addForeignKey('cashdesk_receipts_items', 'id_product', 'products');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('cashdesk_receipts_items', 'id_receipt');
    $this->dropForeignKey('cashdesk_receipts_items', 'id_product');
  }
}