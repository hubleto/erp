<?php

namespace Hubleto\App\Community\Auth\Models\Migrations;

use Hubleto\Framework\Migration;

class Token_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('tokens');
    $this->createTable('tokens', [
      'id' => 'int(8) primary key auto_increment',
      'type' => 'varchar(255)',
      'valid_to' => 'datetime',
      'token' => 'varchar(255)',
    ], ['id', 'valid_to', 'uid' => 'token']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('tokens');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}