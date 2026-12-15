<?php

namespace Hubleto\App\Community\Contacts\Models\Migrations;

use Hubleto\Framework\Migration;

class Contact_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('contacts');
    $this->createTable('contacts', [
      'salutation' => 'varchar(255)',
      'title_before' => 'varchar(255)',
      'first_name' => 'varchar(255)',
      'middle_name' => 'varchar(255)',
      'last_name' => 'varchar(255)',
      'title_after' => 'varchar(255)',
      'id_customer' => 'int(8) NULL default NULL',
      'is_primary' => 'int(1)',
      'is_for_invoicing' => 'int(1)',
      'note' => 'text',
      'date_created' => 'date',
      'is_valid' => 'int(1)',
      'id' => 'int(8) primary key auto_increment',
    ], ['id_customer', 'is_primary', 'is_for_invoicing', 'date_created', 'is_valid', 'id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('contacts');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('contacts', 'id_customer', 'customers');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('contacts', 'id_customer');
  }
}