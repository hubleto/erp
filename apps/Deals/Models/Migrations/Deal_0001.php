<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class Deal_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('deals');
    $this->createTable('deals', [
      'id' => 'int(8) primary key auto_increment',
      'identifier' => 'varchar(255)',
      'title' => 'varchar(255)',
      'id_customer' => 'int(8) NULL default NULL',
      'id_contact' => 'int(8) NULL default NULL',
      'id_lead' => 'int(8) NULL default NULL',
      'version' => 'int(255)',
      'price_excl_vat' => 'decimal(14, 4)',
      'price_incl_vat' => 'decimal(14, 4)',
      'id_currency' => 'int(8) NULL default NULL',
      'date_expected_close' => 'date',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
      'shared_with' => 'text',
      'id_template_quotation' => 'int(8) NULL default NULL',
      'customer_order_number' => 'varchar(255)',
      'id_workflow' => 'int(8) NULL default NULL',
      'id_workflow_step' => 'int(8) NULL default NULL',
      'shared_folder' => 'varchar(255)',
      'note' => 'text',
      'source_channel' => 'int(255)',
      'is_closed' => 'int(1)',
      'deal_result' => 'int(255)',
      'lost_reason' => 'int(8) NULL default NULL',
      'date_result_update' => 'datetime',
      'is_new_customer' => 'int(1)',
      'business_type' => 'int(255)',
      'date_created' => 'datetime',
    ], ['id', 'id_customer', 'id_contact', 'id_lead', 'version', 'id_currency', 'date_expected_close', 'id_owner', 'id_manager', 'id_template_quotation', 'id_workflow', 'id_workflow_step', 'source_channel', 'is_closed', 'deal_result', 'lost_reason', 'date_result_update', 'is_new_customer', 'business_type', 'date_created']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('deals');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('deals', 'id_customer', 'customers');
    $this->addForeignKey('deals', 'id_contact', 'contacts');
    $this->addForeignKey('deals', 'id_lead', 'leads');
    $this->addForeignKey('deals', 'id_currency', 'currencies', onDelete: 'SET NULL');
    $this->addForeignKey('deals', 'id_owner', 'users');
    $this->addForeignKey('deals', 'id_manager', 'users');
    $this->addForeignKey('deals', 'id_template_quotation', 'documents_templates');
    $this->addForeignKey('deals', 'id_workflow', 'workflows');
    $this->addForeignKey('deals', 'id_workflow_step', 'workflow_steps');
    $this->addForeignKey('deals', 'lost_reason', 'deal_lost_reasons');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('deals', 'id_customer');
    $this->dropForeignKey('deals', 'id_contact');
    $this->dropForeignKey('deals', 'id_lead');
    $this->dropForeignKey('deals', 'id_currency');
    $this->dropForeignKey('deals', 'id_owner');
    $this->dropForeignKey('deals', 'id_manager');
    $this->dropForeignKey('deals', 'id_template_quotation');
    $this->dropForeignKey('deals', 'id_workflow');
    $this->dropForeignKey('deals', 'id_workflow_step');
    $this->dropForeignKey('deals', 'lost_reason');
  }
}