<?php

namespace Hubleto\App\Community\PriceLists\Models\Migrations;

use Hubleto\Framework\Migration;

class PriceList_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('price_lists', 'id_company', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('price_lists', 'id_company');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('price_lists', 'id_company', 'companies', name: 'fk__price_lists__id_company');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('price_lists', 'id_company', 'fk__price_lists__id_company');
  }
}