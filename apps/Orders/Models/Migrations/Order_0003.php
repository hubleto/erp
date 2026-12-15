<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Order_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('orders', 'id_document', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('orders', 'id_document');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('orders', 'id_document', 'documents', name: 'fk__orders__id_document');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('orders', 'id_document', 'fk__orders__id_document');
  }
}