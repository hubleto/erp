<?php

namespace Hubleto\App\Community\OAuth\Models\Migrations;

use Hubleto\Framework\Migration;

class Client_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('oauth_clients');
    $this->createTable('oauth_clients', [
      'id' => 'int(8) primary key auto_increment',
      'client_id' => 'varchar(255)',
      'client_secret' => 'varchar(255)',
      'name' => 'varchar(255)',
      'redirect_uri' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('oauth_clients');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}