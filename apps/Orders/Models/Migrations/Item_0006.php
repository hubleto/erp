<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Item_0006 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('orders_items', 'charged_period_start', 'date', index: true);

    $this->addColumn('orders_items', 'charged_period_end', 'date', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('orders_items', 'charged_period_start');
    $this->dropColumn('orders_items', 'charged_period_end');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}