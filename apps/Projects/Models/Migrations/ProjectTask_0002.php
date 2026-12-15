<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

class ProjectTask_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addUnique('projects_tasks', 'id_task', 'id_task_unique');
  }

  public function downgradeSchema(): void
  {
    $this->dropIndex('projects_tasks', 'id_task_unique');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}