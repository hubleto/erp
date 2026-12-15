<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Version_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('documents_versions');
    $this->createTable('documents_versions', [
      'id' => 'int(8) primary key auto_increment',
      'uid' => 'varchar(255)',
      'id_document' => 'int(8) NULL default NULL',
      'file' => 'varchar(255)',
    ], ['id', 'uid', 'id_document']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('documents_versions');
  }

  public function upgradeForeignKeys(): void
  {
    $this->setForeignKeyChecks(false);
    $this->addForeignKey('documents_versions', 'id_document', 'documents', name: 'fk__documents_versions__id_document');
    $this->setForeignKeyChecks(true);
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('documents_versions', 'id_document', 'fk__documents_versions__id_document');
  }
}