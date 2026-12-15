<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Order_0006 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('orders', 'id_company', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('orders', 'id_company');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('orders', 'id_company', 'companies', name: 'fk__orders__id_company');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('orders', 'id_company', 'fk__orders__id_company');
  }
}