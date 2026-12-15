<?php

namespace Hubleto\App\Community\HrPerformance\Models\Migrations;

use Hubleto\Framework\Migration;

class Review_0001 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->createTable('hr_reviews', [
      'id' => 'int(8) primary key auto_increment',
      'id_user' => 'int(8) NULL DEFAULT NULL',
      'id_reviewer' => 'int(8) NULL DEFAULT NULL',
      'period' => 'varchar(255)',
      'date_reviewed' => 'date',
      'score' => 'decimal(14,2)',
      'status' => 'varchar(255)',
      'summary' => 'text',
      'id_workflow' => 'int(8) NULL DEFAULT NULL',
      'id_workflow_step' => 'int(8) NULL DEFAULT NULL',
    ], ['id_user', 'id_reviewer', 'period', 'date_reviewed', 'status', 'id_workflow', 'id_workflow_step'], ifNotExists: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('hr_reviews');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('hr_reviews', 'id_user', 'users', name: 'fk__hr_reviews__id_user');
    $this->addForeignKey('hr_reviews', 'id_reviewer', 'users', name: 'fk__hr_reviews__id_reviewer');
    $this->addForeignKey('hr_reviews', 'id_workflow', 'workflows', name: 'fk__hr_reviews__id_workflow');
    $this->addForeignKey('hr_reviews', 'id_workflow_step', 'workflow_steps', name: 'fk__hr_reviews__id_workflow_step');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('hr_reviews', 'id_user', 'fk__hr_reviews__id_user');
    $this->dropForeignKey('hr_reviews', 'id_reviewer', 'fk__hr_reviews__id_reviewer');
    $this->dropForeignKey('hr_reviews', 'id_workflow', 'fk__hr_reviews__id_workflow');
    $this->dropForeignKey('hr_reviews', 'id_workflow_step', 'fk__hr_reviews__id_workflow_step');
  }
}