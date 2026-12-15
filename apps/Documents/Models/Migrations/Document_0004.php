<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Document_0004 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('documents', 'model', 'varchar(255)', index: true);

    $this->addColumn('documents', 'record_id', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('documents', 'model');
    $this->dropColumn('documents', 'record_id');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}