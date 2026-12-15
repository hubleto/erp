<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class Unit_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('product_units');
    $this->createTable('product_units', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'category' => 'int(255)',
    ], ['id', 'category']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('product_units');
  }

  public function upgradeForeignKeys(): void
  {

  }

  public function downgradeForeignKeys(): void
  {

  }
}
