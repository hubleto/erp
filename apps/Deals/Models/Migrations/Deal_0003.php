<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class Deal_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('deals', 'id_template', 'int(8)', index: true);
    $this->addColumn('deals', 'pdf', 'varchar(255)');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('deals', 'id_template');
    $this->dropColumn('deals', 'pdf');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}