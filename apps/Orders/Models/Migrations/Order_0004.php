<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Order_0004 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('orders', 'date_expiration', 'date', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('orders', 'date_expiration');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}