<?php

namespace Hubleto\App\Community\Shops\Models\Migrations;

use Hubleto\Framework\Migration;

class Shop_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('shops');
    $this->createTable('shops', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'color' => 'char(10)',
      'address' => 'varchar(255)',
      'short_description' => 'text',
      'long_description' => 'text',
      'photo_1' => 'varchar(255)',
      'photo_2' => 'varchar(255)',
      'photo_3' => 'varchar(255)',
      'photo_4' => 'varchar(255)',
      'photo_5' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('shops');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}