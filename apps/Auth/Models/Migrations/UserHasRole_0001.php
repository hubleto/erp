<?php

namespace Hubleto\App\Community\Auth\Models\Migrations;

use Hubleto\Framework\Migration;

class UserHasRole_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('user_has_roles');
    $this->createTable('user_has_roles', [
      'id' => 'int(8) primary key auto_increment',
      'id_user' => 'int(8) NULL default NULL',
      'id_role' => 'int(8) NULL default NULL',
    ], ['id', 'id_user', 'id_role']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('user_has_roles');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('user_has_roles', 'id_user', 'users');
    $this->addForeignKey('user_has_roles', 'id_role', 'user_roles');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('user_has_roles', 'id_user');
    $this->dropForeignKey('user_has_roles', 'id_role');
  }
}