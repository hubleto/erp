<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class Milestone_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('projects_milestones', 'id_responsible', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('projects_milestones', 'id_responsible');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('projects_milestones', 'id_responsible', 'users', name: 'fk__projects_milestones__id_responsible');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('projects_milestones', 'id_responsible', 'fk__projects_milestones__id_responsible');
  }
}