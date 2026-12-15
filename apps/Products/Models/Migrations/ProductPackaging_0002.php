<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class ProductPackaging_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('product_packagings', 'length', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('product_packagings', 'width', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('product_packagings', 'height', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('product_packagings', 'weight', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('product_packagings', 'description', 'text NULL DEFAULT NULL');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('product_packagings', 'length');
    $this->dropColumn('product_packagings', 'width');
    $this->dropColumn('product_packagings', 'height');
    $this->dropColumn('product_packagings', 'weight');
    $this->dropColumn('product_packagings', 'description');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
