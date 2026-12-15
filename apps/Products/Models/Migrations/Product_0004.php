<?php

namespace Hubleto\App\Community\Products\Models\Migrations;

use Hubleto\Framework\Migration;

class Product_0004 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropColumn('products', 'package_length');
    $this->dropColumn('products', 'package_width');
    $this->dropColumn('products', 'package_height');
    $this->dropColumn('products', 'package_volume');
    $this->dropColumn('products', 'package_mass');
    $this->dropColumn('products', 'package_discount');
    $this->dropColumn('products', 'package_description');
    $this->addColumn('products', 'base_measure', 'int(8) NULL DEFAULT 1');
    $this->addColumn('products', 'base_weight', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('products', 'base_length', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('products', 'base_width', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('products', 'base_height', 'decimal(14, 4) NULL DEFAULT NULL');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('products', 'base_measure');
    $this->dropColumn('products', 'base_weight');
    $this->dropColumn('products', 'base_length');
    $this->dropColumn('products', 'base_width');
    $this->dropColumn('products', 'base_height');
    $this->addColumn('products', 'package_length', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('products', 'package_width', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('products', 'package_height', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('products', 'package_volume', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('products', 'package_mass', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('products', 'package_discount', 'decimal(14, 4) NULL DEFAULT NULL');
    $this->addColumn('products', 'package_description', 'text NULL DEFAULT NULL');
  }

  public function upgradeForeignKeys(): void
  {
    $this->dropForeignKey('products', 'id_unit', 'fk_products_id_unit');
    $this->dropIndex('products', 'id_unit');
    $this->dropColumn('products', 'id_unit');
  }

  public function downgradeForeignKeys(): void
  {
    $this->addColumn('products', 'id_unit', 'int(8) NULL DEFAULT NULL', index: true);
    $this->addForeignKey('products', 'id_unit', 'product_units', name: 'fk_products_id_unit');
  }
}
