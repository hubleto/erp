<?php

namespace Hubleto\App\Community\Invoices\Models\Migrations;

use Hubleto\Framework\Migration;

class Profile_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('invoice_profiles');
    $this->createTable('invoice_profiles', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'headline' => 'varchar(255)',
      'id_company' => 'int(8) NULL default NULL',
      'numbering_pattern' => 'varchar(255)',
      'invoice_type_prefixes' => 'text',
      'iban' => 'varchar(255)',
      'swift' => 'varchar(255)',
      'id_currency' => 'int(8) NULL default NULL',
      'is_default' => 'int(1)',
      'due_days' => 'int(255)',
      'stamp_and_signature' => 'varchar(255)',
      'id_template' => 'int(8) NULL default NULL',
      'id_sender_account' => 'int(8) NULL default NULL',
      'id_payment_method' => 'int(8) NULL default NULL',
      'mail_send_invoice_subject' => 'varchar(255)',
      'mail_send_invoice_body' => 'text',
      'mail_send_invoice_cc' => 'varchar(255)',
      'mail_send_invoice_bcc' => 'varchar(255)',
      'mail_send_due_warning_subject' => 'varchar(255)',
      'mail_send_due_warning_body' => 'text',
      'mail_send_due_warning_cc' => 'varchar(255)',
      'mail_send_due_warning_bcc' => 'varchar(255)',
    ], ['id', 'id_company', 'id_currency', 'is_default', 'due_days', 'id_template', 'id_sender_account', 'id_payment_method']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('invoice_profiles');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('invoice_profiles', 'id_company', 'companies');
    $this->addForeignKey('invoice_profiles', 'id_currency', 'currencies');
    $this->addForeignKey('invoice_profiles', 'id_template', 'documents_templates');
    $this->addForeignKey('invoice_profiles', 'id_sender_account', 'mails_accounts');
    $this->addForeignKey('invoice_profiles', 'id_payment_method', 'invoice_payment_methods');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('invoice_profiles', 'id_company');
    $this->dropForeignKey('invoice_profiles', 'id_currency');
    $this->dropForeignKey('invoice_profiles', 'id_template');
    $this->dropForeignKey('invoice_profiles', 'id_sender_account');
    $this->dropForeignKey('invoice_profiles', 'id_payment_method');
  }
}