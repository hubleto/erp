<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

// Attendees of the activity (JSON list of user ids), see the Activity model of the Calendar app.
class ProjectActivity_0002 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->addColumn('project_activities', 'attendees', 'text NULL DEFAULT NULL', after: 'id_owner');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('project_activities', 'attendees');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
