<?php

namespace Hubleto\App\Community\Invoices\Models\Migrations;

use Hubleto\Framework\Migration;

class Invoice_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('invoices', 'id_document', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('invoices', 'id_document');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('invoices', 'id_document', 'documents', name: 'fk__invoices__id_document');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('invoices', 'id_document', 'fk__invoices__id_document');
  }
}