<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class OrderDocument_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('orders_documents');
    $this->createTable('orders_documents', [
      'id' => 'int(8) primary key auto_increment',
      'id_order' => 'int(8) NULL default NULL',
      'id_document' => 'int(8) NULL default NULL',
    ], ['id', 'id_order', 'id_document']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('orders_documents');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('orders_documents', 'id_order', 'orders');
    $this->addForeignKey('orders_documents', 'id_document', 'documents');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('orders_documents', 'id_order');
    $this->dropForeignKey('orders_documents', 'id_document');
  }
}