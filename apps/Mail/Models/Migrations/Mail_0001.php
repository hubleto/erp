<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Mail_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('mails');
    $this->createTable('mails', [
      'id' => 'int(8) primary key auto_increment',
      'mail_number' => 'varchar(255)',
      'mail_id' => 'varchar(255)',
      'id_account' => 'int(8) NULL default NULL',
      'id_mailbox' => 'int(8) NULL default NULL',
      'priority' => 'int(255)',
      'datetime_created' => 'datetime',
      'datetime_scheduled_to_send' => 'datetime',
      'datetime_sent' => 'datetime',
      'datetime_read' => 'datetime',
      'subject' => 'varchar(255)',
      'from' => 'varchar(255)',
      'to' => 'varchar(255)',
      'cc' => 'varchar(255)',
      'bcc' => 'varchar(255)',
      'reply_to' => 'varchar(255)',
      'body_text' => 'text',
      'body_html' => 'text',
      'color' => 'char(10)',
      'is_draft' => 'int(1)',
      'is_template' => 'int(1)',
    ], ['id', 'mail_number', 'mail_id', 'id_account', 'id_mailbox', 'priority', 'datetime_created', 'datetime_scheduled_to_send', 'datetime_sent', 'datetime_read', 'is_draft', 'is_template']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('mails');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('mails', 'id_account', 'mails_accounts');
    $this->addForeignKey('mails', 'id_mailbox', 'mails_mailboxes');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('mails', 'id_account');
    $this->dropForeignKey('mails', 'id_mailbox');
  }
}