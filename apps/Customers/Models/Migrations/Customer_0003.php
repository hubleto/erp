<?php

namespace Hubleto\App\Community\Customers\Models\Migrations;

use Hubleto\Framework\Migration;

class Customer_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('customers', 'id_company', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('customers', 'id_company');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('customers', 'id_company', 'companies', name: 'fk__customers__id_company');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('customers', 'id_company', 'fk__customers__id_company');
  }
}