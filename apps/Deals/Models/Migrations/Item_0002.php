<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class Item_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('deal_items', 'unit_price', 'double(20,4)');
    $this->addColumn('deal_items', 'title', 'varchar(255)');
    $this->addColumn('deal_items', 'position', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('deals', 'unit_price');
    $this->dropColumn('deals', 'title');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}