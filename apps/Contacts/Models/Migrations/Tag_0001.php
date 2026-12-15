<?php

namespace Hubleto\App\Community\Contacts\Models\Migrations;

use Hubleto\Framework\Migration;

class Tag_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('contact_tags');
    $this->createTable('contact_tags', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'color' => 'char(10)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('contact_tags');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}