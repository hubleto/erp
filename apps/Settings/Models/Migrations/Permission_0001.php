<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;

class Permission_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('permissions');
    $this->createTable('permissions', [
      'id' => 'int(8) primary key auto_increment',
      'permission' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('permissions');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}