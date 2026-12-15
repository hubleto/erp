<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class Deal_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('deals', 'description_before', 'text');
    $this->addColumn('deals', 'description_after', 'text');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('deals', 'description_before');
    $this->dropColumn('deals', 'description_after');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}