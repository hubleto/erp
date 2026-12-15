<?php

namespace Hubleto\App\Community\Automat\Models\Migrations;

use Hubleto\Framework\Migration;

// Record model (fully qualified model class name) the automat is evaluated for. Empty = any record model.
class Automat_0002 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->addColumn('automats', 'model', 'varchar(255) NULL DEFAULT NULL', index: true, after: 'trigger');
  }

  public function downgradeSchema(): void
  {
    $this->dropIndex('automats', 'model');
    $this->dropColumn('automats', 'model');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
