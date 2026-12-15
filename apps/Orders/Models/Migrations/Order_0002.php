<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Order_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('orders', 'description_before', 'text');
    $this->addColumn('orders', 'description_after', 'text');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('orders', 'description_before');
    $this->dropColumn('orders', 'description_after');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}