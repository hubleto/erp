<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class DealTask_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('deals_tasks');
    $this->createTable('deals_tasks', [
      'id' => 'int(8) primary key auto_increment',
      'id_deal' => 'int(8) NULL default NULL',
      'id_task' => 'int(8) NULL default NULL',
    ], ['id', 'id_deal', 'id_task']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('deals_tasks');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('deals_tasks', 'id_deal', 'deals');
    $this->addForeignKey('deals_tasks', 'id_task', 'tasks');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('deals_tasks', 'id_deal');
    $this->dropForeignKey('deals_tasks', 'id_task');
  }
}