<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class DealLead_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('deals_leads');
    $this->createTable('deals_leads', [
      'id' => 'int(8) primary key auto_increment',
      'id_deal' => 'int(8) NULL default NULL',
      'id_lead' => 'int(8) NULL default NULL',
    ], ['id', 'id_deal', 'id_lead']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('deals_leads');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('deals_leads', 'id_deal', 'deals');
    $this->addForeignKey('deals_leads', 'id_lead', 'leads');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('deals_leads', 'id_deal');
    $this->dropForeignKey('deals_leads', 'id_lead');
  }
}