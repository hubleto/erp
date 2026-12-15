<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Review_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('documents_reviews');
    $this->createTable('documents_reviews', [
      'id' => 'int(8) primary key auto_increment',
      'uid' => 'varchar(255)',
      'id_document' => 'int(8) NULL default NULL',
      'requested_on' => 'datetime',
      'id_requested_by' => 'int(8) NULL default NULL',
      'reviewed_on' => 'datetime',
      'id_reviewed_by' => 'int(8) NULL default NULL',
      'comments' => 'text',
    ], ['id', 'id_document', 'id_requested_by', 'id_reviewed_by']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('documents_reviews');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('documents_reviews', 'id_document', 'documents', name: 'fk__documents_reviews__id_document');
    $this->addForeignKey('documents_reviews', 'id_requested_by', 'users', name: 'fk__documents_reviews__id_requested_by');
    $this->addForeignKey('documents_reviews', 'id_reviewed_by', 'users', name: 'fk__documents_reviews__id_reviewed_by');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('documents_reviews', 'id_document', 'fk__documents_reviews__id_document');
    $this->dropForeignKey('documents_reviews', 'id_requested_by', 'fk__documents_reviews__id_requested_by');
    $this->dropForeignKey('documents_reviews', 'id_reviewed_by', 'fk__documents_reviews__id_reviewed_by');
  }
}