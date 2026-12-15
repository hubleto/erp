<?php

namespace Hubleto\App\Community\OAuth\Models\Migrations;

use Hubleto\Framework\Migration;

class AuthCode_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('oauth_auth_codes');
    $this->createTable('oauth_auth_codes', [
      'id' => 'int(8) primary key auto_increment',
      'code' => 'varchar(255)',
      'expires_at' => 'varchar(255)',
      'user_id' => 'varchar(255)',
      'client_id' => 'varchar(255)',
      'scopes' => 'varchar(255)',
      'code_challenge' => 'varchar(255)',
      'code_challenge_method' => 'varchar(255)',
      'redirect_uri' => 'varchar(255)',
      'revoked' => 'int(1)',
    ], ['id', 'revoked']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('oauth_auth_codes');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}