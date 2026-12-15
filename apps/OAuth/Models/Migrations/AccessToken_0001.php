<?php

namespace Hubleto\App\Community\OAuth\Models\Migrations;

use Hubleto\Framework\Migration;

class AccessToken_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('oauth_access_tokens');
    $this->createTable('oauth_access_tokens', [
      'id' => 'int(8) primary key auto_increment',
      'access_token' => 'varchar(255)',
      'expires_at' => 'varchar(255)',
      'client_id' => 'varchar(255)',
      'scopes' => 'varchar(255)',
      'revoked' => 'int(1)',
    ], ['id', 'revoked']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('oauth_access_tokens');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}