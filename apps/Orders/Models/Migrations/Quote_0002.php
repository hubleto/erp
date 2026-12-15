<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Quote_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('orders_quotes', 'id_company', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('orders_quotes', 'id_company');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('orders_quotes', 'id_company', 'companies', name: 'fk__orders_quotes__id_company');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('orders_quotes', 'id_company', 'fk__orders_quotes__id_company');
  }
}