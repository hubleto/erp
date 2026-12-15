<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class DealTag_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('cross_deal_tags');
    $this->createTable('cross_deal_tags', [
      'id' => 'int(8) primary key auto_increment',
      'id_deal' => 'int(8) NULL default NULL',
      'id_tag' => 'int(8) NULL default NULL',
    ], ['id', 'id_deal', 'id_tag']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('cross_deal_tags');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('cross_deal_tags', 'id_deal', 'deals');
    $this->addForeignKey('cross_deal_tags', 'id_tag', 'deal_tags');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('cross_deal_tags', 'id_deal');
    $this->dropForeignKey('cross_deal_tags', 'id_tag');
  }
}