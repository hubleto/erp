<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class DealHistory_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('deal_histories');
    $this->createTable('deal_histories', [
      'id' => 'int(8) primary key auto_increment',
      'change_date' => 'date',
      'id_deal' => 'int(8) NULL default NULL',
      'description' => 'varchar(255)',
    ], ['id', 'change_date', 'id_deal']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('deal_histories');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('deal_histories', 'id_deal', 'deals');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('deal_histories', 'id_deal');
  }
}