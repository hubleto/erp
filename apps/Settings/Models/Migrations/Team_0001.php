<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;

class Team_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('teams');
    $this->createTable('teams', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'color' => 'char(10)',
      'description' => 'text',
      'id_manager' => 'int(8) NULL default NULL',
    ], ['id', 'id_manager']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('teams');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('teams', 'id_manager', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('teams', 'id_manager');
  }
}