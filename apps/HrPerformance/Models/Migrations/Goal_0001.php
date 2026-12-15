<?php

namespace Hubleto\App\Community\HrPerformance\Models\Migrations;

use Hubleto\Framework\Migration;

class Goal_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_goals', [
      'id' => 'int(8) primary key auto_increment',
      'id_user' => 'int(8) NULL DEFAULT NULL',
      'title' => 'varchar(255)',
      'description' => 'text',
      'date_due' => 'date',
      'progress' => 'int(8)',
      'status' => 'varchar(255)',
    ], ['id_user', 'date_due', 'status'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_goals');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_goals', 'id_user', 'users', name: 'fk__hr_goals__id_user');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_goals', 'id_user', 'fk__hr_goals__id_user');
  }
}