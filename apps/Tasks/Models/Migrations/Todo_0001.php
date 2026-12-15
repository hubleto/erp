<?php

namespace Hubleto\App\Community\Tasks\Models\Migrations;

use Hubleto\Framework\Migration;

class Todo_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('tasks_todo');
    $this->createTable('tasks_todo', [
      'id' => 'int(8) primary key auto_increment',
      'todo' => 'varchar(255)',
      'id_task' => 'int(8) NULL default NULL',
      'id_responsible' => 'int(8) NULL default NULL',
      'is_closed' => 'int(1)',
      'date_deadline' => 'date',
    ], ['id', 'id_task', 'id_responsible', 'is_closed', 'date_deadline']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('tasks_todo');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('tasks_todo', 'id_task', 'tasks');
    $this->addForeignKey('tasks_todo', 'id_responsible', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('tasks_todo', 'id_task');
    $this->dropForeignKey('tasks_todo', 'id_responsible');
  }
}