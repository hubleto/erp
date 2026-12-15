<?php

namespace Hubleto\App\Community\Invoices\Models\Migrations;

use Hubleto\Framework\Migration;

class Item_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('invoice_items', 'attachment_1', 'varchar(255)');
    $this->addColumn('invoice_items', 'attachment_2', 'varchar(255)');
  }

  public function downgradeSchema(): void
  {
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}