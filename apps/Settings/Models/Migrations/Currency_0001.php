<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;

class Currency_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('currencies');
    $this->createTable('currencies', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'code' => 'varchar(255)',
      'symbol' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('currencies');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}