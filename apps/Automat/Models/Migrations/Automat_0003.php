<?php

namespace Hubleto\App\Community\Automat\Models\Migrations;

use Hubleto\Framework\Migration;

// Automats can be disabled. Only enabled automats are run. Existing automats stay enabled.
class Automat_0003 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->addColumn('automats', 'is_enabled', 'int(1) NOT NULL DEFAULT 1', index: true, after: 'name');
  }

  public function downgradeSchema(): void
  {
    $this->dropIndex('automats', 'is_enabled');
    $this->dropColumn('automats', 'is_enabled');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
