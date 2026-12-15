<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class Item_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('deal_items');
    $this->createTable('deal_items', [
      'id' => 'int(8) primary key auto_increment',
      'id_deal' => 'int(8) NULL default NULL',
      'id_product' => 'int(8) NULL default NULL',
      'order' => 'int(255)',
      'description' => 'text',
      'sales_price' => 'decimal(14, 4)',
      'amount' => 'decimal(14, 4)',
      'vat' => 'decimal(14, 4)',
      'discount' => 'decimal(14, 4)',
      'price_excl_vat' => 'decimal(14, 4)',
      'price_incl_vat' => 'decimal(14, 4)',
    ], ['id', 'id_deal', 'id_product', 'order']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('deal_items');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('deal_items', 'id_deal', 'deals');
    $this->addForeignKey('deal_items', 'id_product', 'products', onDelete: 'SET NULL', onUpdate: 'CASCADE');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('deal_items', 'id_deal');
    $this->dropForeignKey('deal_items', 'id_product');
  }
}