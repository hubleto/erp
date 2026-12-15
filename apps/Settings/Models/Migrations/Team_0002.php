<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;

class Team_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('teams', 'id_company', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('teams', 'id_company');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('teams', 'id_company', 'companies', name: 'fk__teams__id_company');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('teams', 'id_company', 'fk__teams__id_company');
  }
}