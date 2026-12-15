<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Quote_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('orders_quotes');
    $this->createTable('orders_quotes', [
      'id' => 'int(8) primary key auto_increment',
      'id_order' => 'int(8) NULL default NULL',
      'version' => 'int(255)',
      'date_created' => 'date',
      'date_sent' => 'date',
      'id_approved_by' => 'int(8) NULL default NULL',
      'date_approved' => 'date',
      'date_accepted' => 'date',
      'summary' => 'text',
      'online_document_1' => 'varchar(255)',
      'online_document_2' => 'varchar(255)',
      'online_document_3' => 'varchar(255)',
      'online_document_4' => 'varchar(255)',
      'online_document_5' => 'varchar(255)',
      'final_pdf_1' => 'varchar(255)',
      'final_pdf_2' => 'varchar(255)',
      'final_pdf_3' => 'varchar(255)',
      'final_pdf_4' => 'varchar(255)',
      'final_pdf_5' => 'varchar(255)',
      'notes_document_1' => 'text',
      'notes_document_2' => 'text',
      'notes_document_3' => 'text',
      'notes_document_4' => 'text',
      'notes_document_5' => 'text',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
    ], ['id', 'id_order', 'version', 'date_created', 'date_sent', 'id_approved_by', 'date_approved', 'date_accepted', 'id_owner', 'id_manager']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('orders_quotes');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('orders_quotes', 'id_order', 'orders');
    $this->addForeignKey('orders_quotes', 'id_approved_by', 'users');
    $this->addForeignKey('orders_quotes', 'id_owner', 'users');
    $this->addForeignKey('orders_quotes', 'id_manager', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('orders_quotes', 'id_order');
    $this->dropForeignKey('orders_quotes', 'id_approved_by');
    $this->dropForeignKey('orders_quotes', 'id_owner');
    $this->dropForeignKey('orders_quotes', 'id_manager');
  }
}