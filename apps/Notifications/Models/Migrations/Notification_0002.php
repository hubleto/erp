<?php

namespace Hubleto\App\Community\Notifications\Models\Migrations;

use Hubleto\Framework\Migration;

class Notification_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('notifications', 'model', 'varchar(255)', index: true);
    $this->addColumn('notifications', 'record_id', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropIndex('notifications', 'model');
    $this->dropIndex('notifications', 'record_id');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}