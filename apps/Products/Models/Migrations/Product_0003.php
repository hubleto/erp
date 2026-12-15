<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class Product_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropColumn('products', 'unit');
    $this->dropColumn('products', 'package_unit');
    $this->dropColumn('products', 'package_amount');
  }

  public function downgradeSchema(): void
  {
    $this->addColumn('products', 'unit', 'varchar(255) NULL DEFAULT NULL');
    $this->addColumn('products', 'package_unit', 'varchar(255) NULL DEFAULT NULL');
    $this->addColumn('products', 'package_amount', 'decimal(14, 4) NULL DEFAULT NULL');
  }

  public function upgradeForeignKeys(): void
  {

  }

  public function downgradeForeignKeys(): void
  {

  }
}
