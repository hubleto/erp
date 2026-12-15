<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class Deal_0005 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('deals', 'id_company', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('deals', 'id_company');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('deals', 'id_company', 'companies', name: 'fk__deals__id_company');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('deals', 'id_company', 'fk__deals__id_company');
  }
}