<?php

namespace Hubleto\App\Community\HrPerformance\Models\Migrations;

use Hubleto\Framework\Migration;

class Learning_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_learnings', [
      'id' => 'int(8) primary key auto_increment',
      'id_user' => 'int(8) NULL DEFAULT NULL',
      'id_course' => 'int(8) NULL DEFAULT NULL',
      'date_assigned' => 'date',
      'date_due' => 'date',
      'date_completed' => 'date',
      'status' => 'varchar(255)',
      'notes' => 'text',
    ], ['id_user', 'id_course', 'date_assigned', 'date_due', 'status'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_learnings');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_learnings', 'id_user', 'users', name: 'fk__hr_learnings__id_user');
    $this->addForeignKey('hr_learnings', 'id_course', 'hr_courses', name: 'fk__hr_learnings__id_course');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_learnings', 'id_user', 'fk__hr_learnings__id_user');
    $this->dropForeignKey('hr_learnings', 'id_course', 'fk__hr_learnings__id_course');
  }
}