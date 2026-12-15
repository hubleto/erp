<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class ProjectOrder_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('projects_orders');
    $this->createTable('projects_orders', [
      'id' => 'int(8) primary key auto_increment',
      'id_project' => 'int(8) NULL default NULL',
      'id_order' => 'int(8) NULL default NULL',
    ], ['id', 'id_project', 'id_order']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('projects_orders');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('projects_orders', 'id_project', 'projects');
    $this->addForeignKey('projects_orders', 'id_order', 'orders');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('projects_orders', 'id_project');
    $this->dropForeignKey('projects_orders', 'id_order');
  }
}