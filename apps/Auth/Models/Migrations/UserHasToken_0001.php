<?php

namespace Hubleto\App\Community\Auth\Models\Migrations;

use Hubleto\Framework\Migration;

class UserHasToken_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('user_has_tokens');
    $this->createTable('user_has_tokens', [
      'id' => 'int(8) primary key auto_increment',
      'id_user' => 'int(8) NULL default NULL',
      'id_token' => 'int(8) NULL default NULL',
    ], ['id', 'id_user', 'id_token']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('user_has_tokens');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('user_has_tokens', 'id_user', 'users');
    $this->addForeignKey('user_has_tokens', 'id_token', 'tokens');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('user_has_tokens', 'id_user');
    $this->dropForeignKey('user_has_tokens', 'id_token');
  }
}