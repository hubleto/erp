<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class LostReason_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('deal_lost_reasons');
    $this->createTable('deal_lost_reasons', [
      'id' => 'int(8) primary key auto_increment',
      'reason' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('deal_lost_reasons');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}