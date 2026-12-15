<?php

namespace Hubleto\App\Community\Worksheets\Models\Migrations;

use Hubleto\Framework\Migration;

class Activity_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('worksheet_activities');
    $this->createTable('worksheet_activities', [
      'id' => 'int(8) primary key auto_increment',
      'id_worker' => 'int(8) NULL default NULL',
      'id_task' => 'int(8) NULL default NULL',
      'id_type' => 'int(8) NULL default NULL',
      'date_worked' => 'date',
      'worked_hours' => 'decimal(14, 2)',
      'description' => 'text',
      'is_approved' => 'int(1)',
      'is_chargeable' => 'int(1)',
      'datetime_created' => 'datetime',
    ], ['id', 'id_worker', 'id_task', 'id_type', 'date_worked', 'is_approved', 'is_chargeable', 'datetime_created']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('worksheet_activities');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('worksheet_activities', 'id_worker', 'users');
    $this->addForeignKey('worksheet_activities', 'id_task', 'tasks');
    $this->addForeignKey('worksheet_activities', 'id_type', 'worksheet_activities_types');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('worksheet_activities', 'id_worker');
    $this->dropForeignKey('worksheet_activities', 'id_task');
    $this->dropForeignKey('worksheet_activities', 'id_type');
  }
}