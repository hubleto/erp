<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class ProjectDeal_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('projects_deals');
    $this->createTable('projects_deals', [
      'id' => 'int(8) primary key auto_increment',
      'id_project' => 'int(8) NULL default NULL',
      'id_deal' => 'int(8) NULL default NULL',
    ], ['id', 'id_project', 'id_deal']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('projects_deals');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('projects_deals', 'id_project', 'projects');
    $this->addForeignKey('projects_deals', 'id_deal', 'deals');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('projects_deals', 'id_project');
    $this->dropForeignKey('projects_deals', 'id_deal');
  }
}