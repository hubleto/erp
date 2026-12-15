<?php

namespace Hubleto\App\Community\Leads\Models\Migrations;

use Hubleto\Framework\Migration;

class LeadHistory_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('lead_histories');
    $this->createTable('lead_histories', [
      'id' => 'int(8) primary key auto_increment',
      'change_date' => 'date',
      'id_lead' => 'int(8) NULL default NULL',
      'description' => 'text',
    ], ['id', 'change_date', 'id_lead']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('lead_histories');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('lead_histories', 'id_lead', 'leads');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('lead_histories', 'id_lead');
  }
}