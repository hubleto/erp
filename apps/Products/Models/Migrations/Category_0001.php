<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class Category_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('product_categories');
    $this->createTable('product_categories', [
      'id' => 'int(8) primary key auto_increment',
      'id_parent' => 'int(8) NULL default NULL',
      'name' => 'varchar(255)',
      'color' => 'char(10)',
      'short_description' => 'text',
      'long_description' => 'text',
      'photo_1' => 'varchar(255)',
      'photo_2' => 'varchar(255)',
      'photo_3' => 'varchar(255)',
      'photo_4' => 'varchar(255)',
      'photo_5' => 'varchar(255)',
      'url_slug' => 'varchar(255)',
    ], ['id', 'id_parent']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('product_categories');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('product_categories', 'id_parent', 'product_categories');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('product_categories', 'id_parent');
  }
}