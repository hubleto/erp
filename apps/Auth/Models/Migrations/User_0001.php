<?php

namespace Hubleto\App\Community\Auth\Models\Migrations;

use Hubleto\Framework\Migration;

class User_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('users');
    $this->createTable('users', [
      'id' => 'int(8) primary key auto_increment',
      'email' => 'varchar(255)',
      'login' => 'varchar(255)',
      'password' => 'varchar(255)',
      'type' => 'int(255)',
      'is_active' => 'int(1)',
      'last_login_time' => 'datetime',
      'last_login_ip' => 'varchar(255)',
      'last_access_time' => 'datetime',
      'last_access_ip' => 'varchar(255)',
      'first_name' => 'varchar(255)',
      'last_name' => 'varchar(255)',
      'nick' => 'varchar(255)',
      'position' => 'varchar(255)',
      'phone_1' => 'varchar(255)',
      'phone_2' => 'varchar(255)',
      'photo' => 'varchar(255)',
      'language' => 'varchar(255)',
      'timezone' => 'varchar(255)',
      'apps' => 'text',
      'permissions' => 'text',
    ], ['id', 'type', 'is_active', 'last_login_time', 'last_access_time'], ['login']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('users');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}