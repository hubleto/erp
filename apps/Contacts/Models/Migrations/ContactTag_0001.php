<?php

namespace Hubleto\App\Community\Contacts\Models\Migrations;

use Hubleto\Framework\Migration;

class ContactTag_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('contact_contact_tags');
    $this->createTable('contact_contact_tags', [
      'id' => 'int(8) primary key auto_increment',
      'id_contact' => 'int(8) NULL default NULL',
      'id_tag' => 'int(8) NULL default NULL',
    ], ['id', 'id_contact', 'id_tag']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('contact_contact_tags');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('contact_contact_tags', 'id_contact', 'contacts', name: 'fk__contact_contact_tags__id_contact');
    $this->addForeignKey('contact_contact_tags', 'id_tag', 'contact_tags', name: 'fk__contact_contact_tags__id_tag');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('contact_contact_tags', 'id_contact', 'fk__contact_contact_tags__id_contact');
    $this->dropForeignKey('contact_contact_tags', 'id_tag', 'fk__contact_contact_tags__id_tag');
  }
}