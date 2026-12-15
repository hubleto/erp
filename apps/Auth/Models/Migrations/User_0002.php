<?php

namespace Hubleto\App\Community\Auth\Models\Migrations;

use Hubleto\Framework\Migration;

class User_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('users', 'force_signout', 'int(1)', index: true, after: 'is_active');
    $this->db->execute('update `users` set `force_signout` = 0');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('users', 'force_signout');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
