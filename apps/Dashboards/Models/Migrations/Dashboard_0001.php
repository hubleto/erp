<?php

namespace Hubleto\App\Community\Dashboards\Models\Migrations;

use Hubleto\Framework\Migration;

class Dashboard_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('dashboards');
    $this->createTable('dashboards', [
      'id' => 'int(8) primary key auto_increment',
      'id_owner' => 'int(8) NULL default NULL',
      'title' => 'varchar(255)',
      'slug' => 'varchar(255)',
      'color' => 'char(10)',
      'is_default' => 'int(1)',
    ], ['id', 'id_owner', 'is_default']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('dashboards');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('dashboards', 'id_owner', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('dashboards', 'id_owner');
  }
}