<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

// Activity for everyone: every user can see it, see the Activity model of the Calendar app.
class OrderActivity_0003 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->addColumn('order_activities', 'for_everyone', 'int(1) NOT NULL DEFAULT 0', after: 'attendees');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('order_activities', 'for_everyone');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
