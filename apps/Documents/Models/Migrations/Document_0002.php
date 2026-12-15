<?php

namespace Hubleto\App\Community\Documents\Models\Migrations;

use Hubleto\Framework\Migration;

class Document_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('documents', 'is_public', 'int(1)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('documents', 'is_public');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}