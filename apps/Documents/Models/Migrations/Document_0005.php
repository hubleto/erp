<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Document_0005 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('documents', 'created_on', 'datetime', index: true);

    $this->addColumn('documents', 'id_created_by', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('documents', 'created_on');
    $this->dropColumn('documents', 'id_created_by');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('documents', 'id_created_by', 'users', name: 'fk__documents__id_created_by');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('documents', 'id_created_by', 'fk__documents__id_created_by');
  }
}