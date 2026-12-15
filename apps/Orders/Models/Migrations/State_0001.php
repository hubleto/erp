<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class State_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('order_states');
    $this->createTable('order_states', [
      'id' => 'int(8) primary key auto_increment',
      'title' => 'varchar(255)',
      'code' => 'varchar(255)',
      'color' => 'char(10)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('order_states');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}