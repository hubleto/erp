<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Payment_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('orders_payments', 'id_company', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('orders_payments', 'id_company');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('orders_payments', 'id_company', 'companies', name: 'fk__orders_payments__id_company');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('orders_payments', 'id_company', 'fk__orders_payments__id_company');
  }
}