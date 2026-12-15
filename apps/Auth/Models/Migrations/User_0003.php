<?php

namespace Hubleto\App\Community\Auth\Models\Migrations;

use Hubleto\Framework\Migration;

class User_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('users', 'password_last_change', 'datetime', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('users', 'password_last_change');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
