<?php

namespace Hubleto\App\Community\Leads\Models\Migrations;

use Hubleto\Framework\Migration;

class LeadDocument_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('lead_documents');
    $this->createTable('lead_documents', [
      'id' => 'int(8) primary key auto_increment',
      'id_lead' => 'int(8) NULL default NULL',
      'id_document' => 'int(8) NULL default NULL',
    ], ['id', 'id_lead', 'id_document']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('lead_documents');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('lead_documents', 'id_lead', 'leads');
    $this->addForeignKey('lead_documents', 'id_document', 'documents');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('lead_documents', 'id_lead');
    $this->dropForeignKey('lead_documents', 'id_document');
  }
}