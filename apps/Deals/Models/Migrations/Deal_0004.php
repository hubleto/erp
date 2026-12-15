<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class Deal_0004 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('deals', 'id_document', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('deals', 'id_document');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('deals', 'id_document', 'documents', name: 'fk__deals__id_document');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('deals', 'id_document', 'fk__deals__id_document');
  }
}