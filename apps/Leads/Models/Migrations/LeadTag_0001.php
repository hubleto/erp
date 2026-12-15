<?php

namespace Hubleto\App\Community\Leads\Models\Migrations;

use Hubleto\Framework\Migration;

class LeadTag_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('cross_lead_tags');
    $this->createTable('cross_lead_tags', [
      'id' => 'int(8) primary key auto_increment',
      'id_lead' => 'int(8) NULL default NULL',
      'id_tag' => 'int(8) NULL default NULL',
    ], ['id', 'id_lead', 'id_tag']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('cross_lead_tags');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('cross_lead_tags', 'id_lead', 'leads', onDelete: 'CASCADE', onUpdate: 'CASCADE');
    $this->addForeignKey('cross_lead_tags', 'id_tag', 'lead_tags', onDelete: 'CASCADE', onUpdate: 'CASCADE');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('cross_lead_tags', 'id_lead');
    $this->dropForeignKey('cross_lead_tags', 'id_tag');
  }
}