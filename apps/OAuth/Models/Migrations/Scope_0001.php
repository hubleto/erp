<?php

namespace Hubleto\App\Community\OAuth\Models\Migrations;

use Hubleto\Framework\Migration;

class Scope_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('oauth_scopes');
    $this->createTable('oauth_scopes', [
      'id' => 'int(8) primary key auto_increment',
      'scope_id' => 'varchar(255)',
      'description' => 'varchar(255)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('oauth_scopes');
  }

  public function upgradeForeignKeys(): void
  {
    
  }

  public function downgradeForeignKeys(): void
  {
    
  }
}