<?php

namespace Hubleto\App\Community\Auth\Models\Migrations;

use Hubleto\Framework\Migration;

class User_0004 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('users', 'id_active_company', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('users', 'id_active_company');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('users', 'id_active_company', 'companies', name: 'fk__users__id_active_company');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('users', 'id_active_company', 'fk__users__id_active_company');
  }
}
