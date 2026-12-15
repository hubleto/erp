<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Index_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('mails_index');
    $this->createTable('mails_index', [
      'id' => 'int(8) primary key auto_increment',
      'id_mail' => 'int(8) NULL default NULL',
      'id_from' => 'int(8) NULL default NULL',
      'id_to' => 'int(8) NULL default NULL',
      'id_cc' => 'int(8) NULL default NULL',
      'id_bcc' => 'int(8) NULL default NULL',
    ], ['id', 'id_mail', 'id_from', 'id_to', 'id_cc', 'id_bcc']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('mails_index');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('mails_index', 'id_mail', 'mails');
    $this->addForeignKey('mails_index', 'id_from', 'users');
    $this->addForeignKey('mails_index', 'id_to', 'users');
    $this->addForeignKey('mails_index', 'id_cc', 'users');
    $this->addForeignKey('mails_index', 'id_bcc', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('mails_index', 'id_mail');
    $this->dropForeignKey('mails_index', 'id_from');
    $this->dropForeignKey('mails_index', 'id_to');
    $this->dropForeignKey('mails_index', 'id_cc');
    $this->dropForeignKey('mails_index', 'id_bcc');
  }
}