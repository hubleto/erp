<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class ProjectRate_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('projects_rates');
    $this->createTable('projects_rates', [
      'id' => 'int(8) primary key auto_increment',
      'id_project' => 'int(8) NULL default NULL',
      'id_user' => 'int(8) NULL default NULL',
      'rate' => 'double(14,2) NULL default NULL',
    ], ['id', 'id_project', 'id_user']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('projects_rates');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('projects_rates', 'id_project', 'projects', name: 'fk__projects_rates__id_project');
    $this->addForeignKey('projects_rates', 'id_user', 'users', name: 'fk__projects_rates__id_user');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('projects_rates', 'id_project', 'fk__projects_rates__id_project');
    $this->dropForeignKey('projects_rates', 'id_user', 'fk__projects_rates__id_user');
  }
}