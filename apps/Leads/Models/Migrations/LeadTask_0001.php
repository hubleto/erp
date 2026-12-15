<?php

namespace Hubleto\App\Community\Leads\Models\Migrations;

use Hubleto\Framework\Migration;

class LeadTask_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('leads_tasks');
    $this->createTable('leads_tasks', [
      'id' => 'int(8) primary key auto_increment',
      'id_lead' => 'int(8) NULL default NULL',
      'id_task' => 'int(8) NULL default NULL',
    ], ['id', 'id_lead', 'id_task']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('leads_tasks');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('leads_tasks', 'id_lead', 'leads');
    $this->addForeignKey('leads_tasks', 'id_task', 'tasks');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('leads_tasks', 'id_lead');
    $this->dropForeignKey('leads_tasks', 'id_task');
  }
}