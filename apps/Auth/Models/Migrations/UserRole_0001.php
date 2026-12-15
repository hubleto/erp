<?php

namespace Hubleto\App\Community\Auth\Models\Migrations;

use Hubleto\Framework\Migration;

class UserRole_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('user_roles');
    $this->createTable('user_roles', [
      'id' => 'int(8) primary key auto_increment',
      'role' => 'varchar(255)',
      'grant_all' => 'int(1)',
      'description' => 'varchar(255)',
      'is_default' => 'int(1)',
      'permissions' => 'text',
    ], ['id', 'grant_all', 'is_default']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('user_roles');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}