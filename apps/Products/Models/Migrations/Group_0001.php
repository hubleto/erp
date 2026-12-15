<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class Group_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('product_groups');
    $this->createTable('product_groups', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('product_groups');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}