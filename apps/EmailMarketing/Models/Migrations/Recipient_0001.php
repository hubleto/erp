<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class Recipient_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('email_marketing_recipients');
    $this->createTable('email_marketing_recipients', [
      'id' => 'int(8) primary key auto_increment',
      'id_email' => 'int(8) NULL default NULL',
      'id_contact' => 'int(8) NULL default NULL',
      'email' => 'varchar(255)',
      'first_name' => 'varchar(255)',
      'last_name' => 'varchar(255)',
      'salutation' => 'varchar(255)',
      'variables' => 'text',
      'id_mail' => 'int(8) NULL default NULL',
      'notes' => 'text',
    ], ['id', 'id_email', 'id_contact', 'id_mail', 'email'], ['email_marketing_recipients__id_email__email' => ['id_email', 'email']]);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('email_marketing_recipients');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('email_marketing_recipients', 'id_email', 'email_marketing_recipients', name: 'fk__email_marketing_recipients__id_email');
    $this->addForeignKey('email_marketing_recipients', 'id_contact', 'contacts', name: 'fk__email_marketing_recipients__id_contact');
    $this->addForeignKey('email_marketing_recipients', 'id_mail', 'mails', name: 'fk__email_marketing_recipients__id_mail');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('email_marketing_recipients', 'id_email', 'fk__email_marketing_recipients__id_email');
    $this->dropForeignKey('email_marketing_recipients', 'id_contact', 'fk__email_marketing_recipients__id_contact');
    $this->dropForeignKey('email_marketing_recipients', 'id_mail', 'fk__email_marketing_recipients__id_mail');
  }
}