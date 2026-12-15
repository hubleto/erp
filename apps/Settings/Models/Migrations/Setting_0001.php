<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;

class Setting_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('settings');
    $this->createTable('settings', [
      'id' => 'int(8) primary key auto_increment',
      'key' => 'varchar(255)',
      'value' => 'text',
      'id_owner' => 'int(8) NULL default NULL',
    ], ['id', 'id_owner'], ['key']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('settings');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('settings', 'id_owner', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('settings', 'id_owner');
  }
}