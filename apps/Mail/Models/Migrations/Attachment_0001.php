<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Attachment_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('mails_attachments');
    $this->createTable('mails_attachments', [
      'id' => 'int(8) primary key auto_increment',
      'id_mail' => 'int(8) NULL default NULL',
      'name' => 'varchar(255)',
      'file' => 'varchar(255)',
    ], ['id', 'id_mail']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('mails_attachments');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('mails_attachments', 'id_mail', 'mails');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('mails_attachments', 'id_mail');
  }
}