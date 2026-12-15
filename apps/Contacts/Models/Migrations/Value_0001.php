<?php

namespace Hubleto\App\Community\Contacts\Models\Migrations;

use Hubleto\Framework\Migration;

class Value_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('contact_values');
    $this->createTable('contact_values', [
      'id' => 'int(8) primary key auto_increment',
      'id_contact' => 'int(8) NULL default NULL',
      'id_category' => 'int(8) NULL default NULL',
      'type' => 'varchar(255)',
      'value' => 'varchar(255)',
    ], ['id', 'id_contact', 'id_category', 'type']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('contact_values');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('contact_values', 'id_contact', 'contacts', onDelete: 'CASCADE', onUpdate: 'CASCADE');
    $this->addForeignKey('contact_values', 'id_category', 'contact_categories');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('contact_values', 'id_contact');
    $this->dropForeignKey('contact_values', 'id_category');
  }
}