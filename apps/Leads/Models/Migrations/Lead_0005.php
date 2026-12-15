<?php

namespace Hubleto\App\Community\Leads\Models\Migrations;

use Hubleto\Framework\Migration;

class Lead_0005 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('leads', 'id_company', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('leads', 'id_company');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('leads', 'id_company', 'companies', name: 'fk__leads__id_company');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('leads', 'id_company', 'fk__leads__id_company');
  }
}