<?php

namespace Hubleto\App\Community\Customers\Models\Migrations;

use Hubleto\Framework\Migration;

class CustomerDocument_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('customer_documents');
    $this->createTable('customer_documents', [
      'id' => 'int(8) primary key auto_increment',
      'id_customer' => 'int(8) NULL default NULL',
      'id_document' => 'int(8) NULL default NULL',
    ], ['id', 'id_customer', 'id_document']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('customer_documents');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('customer_documents', 'id_customer', 'customers', onDelete: 'CASCADE', onUpdate: 'CASCADE');
    $this->addForeignKey('customer_documents', 'id_document', 'documents', onDelete: 'CASCADE', onUpdate: 'CASCADE');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('customer_documents', 'id_customer');
    $this->dropForeignKey('customer_documents', 'id_document');
  }
}