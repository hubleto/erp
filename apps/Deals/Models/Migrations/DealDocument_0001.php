<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class DealDocument_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('deal_documents');
    $this->createTable('deal_documents', [
      'id' => 'int(8) primary key auto_increment',
      'id_deal' => 'int(8) NULL default NULL',
      'id_document' => 'int(8) NULL default NULL',
    ], ['id', 'id_deal', 'id_document']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('deal_documents');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('deal_documents', 'id_deal', 'deals', onDelete: 'CASCADE', onUpdate: 'CASCADE');
    $this->addForeignKey('deal_documents', 'id_document', 'documents', onDelete: 'CASCADE', onUpdate: 'CASCADE');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('deal_documents', 'id_deal');
    $this->dropForeignKey('deal_documents', 'id_document');
  }
}