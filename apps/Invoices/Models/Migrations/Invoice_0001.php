<?php

namespace Hubleto\App\Community\Invoices\Models\Migrations;

use Hubleto\Framework\Migration;

class Invoice_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('invoices');
    $this->createTable('invoices', [
      'id' => 'int(8) primary key auto_increment',
      'inbound_outbound' => 'int(255)',
      'id_profile' => 'int(8) NULL default NULL',
      'id_issued_by' => 'int(8) NULL default NULL',
      'id_payment_method' => 'int(8) NULL default NULL',
      'id_customer' => 'int(8) NULL default NULL',
      'id_supplier' => 'int(8) NULL default NULL',
      'type' => 'int(255)',
      'number' => 'varchar(255)',
      'number_external' => 'varchar(255)',
      'description_before' => 'varchar(255)',
      'description_after' => 'varchar(255)',
      'vs' => 'varchar(255)',
      'cs' => 'varchar(255)',
      'ss' => 'varchar(255)',
      'date_issue' => 'date',
      'date_delivery' => 'date',
      'date_due' => 'date',
      'date_payment' => 'date',
      'date_sent' => 'date',
      'id_currency' => 'int(8) NULL default NULL',
      'total_excl_vat' => 'decimal(14, 2)',
      'total_incl_vat' => 'decimal(14, 2)',
      'total_payments' => 'decimal(14, 2)',
      'notes' => 'text',
      'id_workflow' => 'int(8) NULL default NULL',
      'id_workflow_step' => 'int(8) NULL default NULL',
      'id_template' => 'int(8) NULL default NULL',
      'pdf' => 'varchar(255)',
    ], ['id', 'inbound_outbound', 'id_profile', 'id_issued_by', 'id_payment_method', 'id_customer', 'id_supplier', 'type', 'date_issue', 'date_delivery', 'date_due', 'date_payment', 'date_sent', 'id_currency', 'id_workflow', 'id_workflow_step', 'id_template']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('invoices');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('invoices', 'id_profile', 'invoice_profiles');
    $this->addForeignKey('invoices', 'id_issued_by', 'users');
    $this->addForeignKey('invoices', 'id_payment_method', 'invoice_payment_methods');
    $this->addForeignKey('invoices', 'id_customer', 'customers');
    $this->addForeignKey('invoices', 'id_supplier', 'suppliers');
    $this->addForeignKey('invoices', 'id_currency', 'currencies');
    $this->addForeignKey('invoices', 'id_workflow', 'workflows');
    $this->addForeignKey('invoices', 'id_workflow_step', 'workflow_steps');
    $this->addForeignKey('invoices', 'id_template', 'documents_templates');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('invoices', 'id_profile');
    $this->dropForeignKey('invoices', 'id_issued_by');
    $this->dropForeignKey('invoices', 'id_payment_method');
    $this->dropForeignKey('invoices', 'id_customer');
    $this->dropForeignKey('invoices', 'id_supplier');
    $this->dropForeignKey('invoices', 'id_currency');
    $this->dropForeignKey('invoices', 'id_workflow');
    $this->dropForeignKey('invoices', 'id_workflow_step');
    $this->dropForeignKey('invoices', 'id_template');
  }
}