<?php

namespace Hubleto\App\Community\Leads\Models\Migrations;

use Hubleto\Framework\Migration;

class LostReason_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('lead_lost_reasons');
    $this->createTable('lead_lost_reasons', [
      'id' => 'int(8) primary key auto_increment',
      'reason' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('lead_lost_reasons');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}