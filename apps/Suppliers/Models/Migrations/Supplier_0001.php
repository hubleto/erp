<?php

namespace Hubleto\App\Community\Suppliers\Models\Migrations;

use Hubleto\Framework\Migration;

class Supplier_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('suppliers');
    $this->createTable('suppliers', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'address' => 'varchar(255)',
      'city' => 'varchar(255)',
      'postal_code' => 'varchar(255)',
      'id_country' => 'int(8) NULL default NULL',
      'id_contact' => 'int(8) NULL default NULL',
      'order_email' => 'varchar(255)',
      'tax_id' => 'varchar(255)',
      'company_id' => 'varchar(255)',
      'vat_id' => 'varchar(255)',
      'payment_account' => 'varchar(255)',
    ], ['id', 'id_country', 'id_contact']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('suppliers');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('suppliers', 'id_country', 'countries');
    $this->addForeignKey('suppliers', 'id_contact', 'contacts');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('suppliers', 'id_country');
    $this->dropForeignKey('suppliers', 'id_contact');
  }
}