<?php

namespace Hubleto\App\Community\Workflow\Models\Migrations;

use Hubleto\Framework\Migration;

class Workflow_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('workflows');
    $this->createTable('workflows', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'order' => 'int(255)',
      'description' => 'varchar(255)',
      'show_in_kanban' => 'int(1)',
      'group' => 'varchar(255)',
    ], ['id', 'order', 'show_in_kanban', 'group']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('workflows');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}