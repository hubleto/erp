<?php

namespace Hubleto\App\Community\PriceLists\Models\Migrations;

class PriceListHasDocument_0001 extends \Hubleto\Framework\Migration
{
  public function upgradeSchema(): void
  {
    $this->dropTable('price_lists_documents');
    $this->createTable('price_lists_documents', [
      'id' => 'int(8) primary key auto_increment',
      'id_price_list' => 'int(8) NULL default NULL',
      'id_document' => 'int(8) NULL default NULL',
    ], ['id', 'id_price_list', 'id_document']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('price_lists_documents');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('price_lists_documents', 'id_price_list', 'price_lists', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_documents', 'id_document', 'documents', onDelete: 'CASCADE');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('price_lists_documents', 'id_price_list');
    $this->dropForeignKey('price_lists_documents', 'id_document');
  }
}
