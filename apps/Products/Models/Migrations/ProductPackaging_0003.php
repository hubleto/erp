<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

// Packaging levels are part of the product, so they go when the product goes. Products with
// history (orders, stock, lots) stay protected by those tables' own keys.
class ProductPackaging_0003 extends Migration
{

  public function upgradeSchema(): void
  {
  }

  public function downgradeSchema(): void
  {
  }

  public function upgradeForeignKeys(): void
  {
    $this->dropForeignKey('product_packagings', 'id_product', 'fk_product_packagings_id_product');
    $this->addForeignKey('product_packagings', 'id_product', 'products', onDelete: 'CASCADE', name: 'fk_product_packagings_id_product');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('product_packagings', 'id_product', 'fk_product_packagings_id_product');
    $this->addForeignKey('product_packagings', 'id_product', 'products', name: 'fk_product_packagings_id_product');
  }
}
