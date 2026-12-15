<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Account_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('mails_accounts');
    $this->createTable('mails_accounts', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'color' => 'char(10)',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
      'sender_email' => 'varchar(255)',
      'sender_name' => 'varchar(255)',
      'imap_host' => 'varchar(255)',
      'imap_port' => 'int(255)',
      'imap_encryption' => 'varchar(255)',
      'imap_username' => 'varchar(255)',
      'imap_password' => 'varchar(255)',
      'smtp_host' => 'varchar(255)',
      'smtp_port' => 'int(255)',
      'smtp_encryption' => 'varchar(255)',
      'smtp_username' => 'varchar(255)',
      'smtp_password' => 'varchar(255)',
    ], ['id', 'id_owner', 'id_manager', 'imap_port', 'smtp_port']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('mails_accounts');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('mails_accounts', 'id_owner', 'users');
    $this->addForeignKey('mails_accounts', 'id_manager', 'users');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('mails_accounts', 'id_owner');
    $this->dropForeignKey('mails_accounts', 'id_manager');
  }
}