<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class Expense_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('projects_expenses');
    $this->createTable('projects_expenses', [
      'id' => 'int(8) primary key auto_increment',
      'id_project' => 'int(8) NULL default NULL',
      'reason' => 'varchar(255)',
      'date' => 'date',
      'amount' => 'decimal(14, 4)',
      'id_approved_by' => 'int(8) NULL default NULL',
      'id_spent_by' => 'int(8) NULL default NULL',
    ], ['id', 'id_project', 'date', 'id_approved_by', 'id_spent_by']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('projects_expenses');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('projects_expenses', 'id_project', 'projects');
    $this->addForeignKey('projects_expenses', 'id_approved_by', 'users');
    $this->addForeignKey('projects_expenses', 'id_spent_by', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('projects_expenses', 'id_project');
    $this->dropForeignKey('projects_expenses', 'id_approved_by');
    $this->dropForeignKey('projects_expenses', 'id_spent_by');
  }
}