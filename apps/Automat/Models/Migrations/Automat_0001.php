<?php

namespace Hubleto\App\Community\Automat\Models\Migrations;

use Hubleto\Framework\Migration;

class Automat_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('automats');
    $this->createTable('automats', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'trigger' => 'varchar(255)',
      'execution_order' => 'int(255)',
      'description' => 'varchar(255)',
      'conditions' => 'json',
      'actions' => 'json',
    ], ['id', 'trigger', 'execution_order']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('automats');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}