<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Mailbox_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('mails_mailboxes');
    $this->createTable('mails_mailboxes', [
      'id' => 'int(8) primary key auto_increment',
      'id_account' => 'int(8) NULL default NULL',
      'name' => 'varchar(255)',
      'attributes' => 'varchar(255)',
    ], ['id', 'id_account']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('mails_mailboxes');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('mails_mailboxes', 'id_account', 'mails_accounts');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('mails_mailboxes', 'id_account');
  }
}