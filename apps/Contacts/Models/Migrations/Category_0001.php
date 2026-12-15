<?php

namespace Hubleto\App\Community\Contacts\Models\Migrations;

use Hubleto\Framework\Migration;

class Category_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('contact_categories');
    $this->createTable('contact_categories', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('contact_categories');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}