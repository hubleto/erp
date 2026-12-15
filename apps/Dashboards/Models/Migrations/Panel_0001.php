<?php

namespace Hubleto\App\Community\Dashboards\Models\Migrations;

use Hubleto\Framework\Migration;

class Panel_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('dashboards_panels');
    $this->createTable('dashboards_panels', [
      'id' => 'int(8) primary key auto_increment',
      'id_dashboard' => 'int(8) NULL default NULL',
      'board_url_slug' => 'varchar(255)',
      'title' => 'varchar(255)',
      'width' => 'int(255)',
      'position' => 'int(255)',
      'configuration' => 'text',
    ], ['id', 'id_dashboard', 'width', 'position']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('dashboards_panels');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('dashboards_panels', 'id_dashboard', 'dashboards', onDelete: 'CASCADE', onUpdate: 'CASCADE');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('dashboards_panels', 'id_dashboard');
  }
}