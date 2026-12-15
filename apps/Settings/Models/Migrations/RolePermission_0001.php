<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;

class RolePermission_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('role_permissions');
    $this->createTable('role_permissions', [
      'id' => 'int(8) primary key auto_increment',
      'id_permission' => 'int(8) NULL default NULL',
      'id_role' => 'int(8) NULL default NULL',
    ], ['id', 'id_permission', 'id_role']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('role_permissions');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('role_permissions', 'id_permission', 'permissions');
    $this->addForeignKey('role_permissions', 'id_role', 'user_roles');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('role_permissions', 'id_permission');
    $this->dropForeignKey('role_permissions', 'id_role');
  }
}