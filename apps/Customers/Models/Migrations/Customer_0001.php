<?php

namespace Hubleto\App\Community\Customers\Models\Migrations;

use Hubleto\Framework\Migration;

class Customer_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('customers');
    $this->createTable('customers', [
      'name' => 'varchar(255)',
      'identifier' => 'varchar(255)',
      'street_line_1' => 'varchar(255)',
      'street_line_2' => 'varchar(255)',
      'region' => 'varchar(255)',
      'city' => 'varchar(255)',
      'postal_code' => 'varchar(255)',
      'id_country' => 'int(8) NULL default NULL',
      'vat_id' => 'varchar(255)',
      'customer_id' => 'varchar(255)',
      'tax_id' => 'varchar(255)',
      'note' => 'text',
      'date_created' => 'date',
      'is_active' => 'int(1)',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
      'shared_with' => 'text',
      'shared_folder' => 'varchar(255)',
      'id' => 'int(8) primary key auto_increment',
    ], ['id_country', 'date_created', 'is_active', 'id_owner', 'id_manager', 'id'], ['name', 'customer_id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('customers');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('customers', 'id_country', 'countries');
    $this->addForeignKey('customers', 'id_owner', 'users');
    $this->addForeignKey('customers', 'id_manager', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('customers', 'id_country');
    $this->dropForeignKey('customers', 'id_owner');
    $this->dropForeignKey('customers', 'id_manager');
  }
}