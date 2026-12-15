<?php

namespace Hubleto\App\Community\Leads\Models\Migrations;

use Hubleto\Framework\Migration;

class Lead_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('leads', 'email', 'varchar(255)', index: true, after: 'id');
    $this->addColumn('leads', 'phone', 'varchar(255)', after: 'email');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('leads', 'email');
    $this->dropColumn('leads', 'phone');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}