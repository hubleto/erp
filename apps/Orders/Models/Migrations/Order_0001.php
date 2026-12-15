<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Order_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('orders');
    $this->createTable('orders', [
      'id' => 'int(8) primary key auto_increment',
      'purchase_sales' => 'int(255)',
      'identifier' => 'varchar(255)',
      'identifier_external' => 'varchar(255)',
      'title' => 'varchar(255)',
      'id_customer' => 'int(8) NULL default NULL',
      'id_supplier' => 'int(8) NULL default NULL',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
      'shared_with' => 'text',
      'id_workflow' => 'int(8) NULL default NULL',
      'id_workflow_step' => 'int(8) NULL default NULL',
      'price_excl_vat' => 'decimal(14, 4)',
      'price_incl_vat' => 'decimal(14, 4)',
      'payment_period' => 'int(255)',
      'prepaid_working_hours' => 'int(255)',
      'prepaid_working_hours_period' => 'int(255)',
      'id_currency' => 'int(8) NULL default NULL',
      'date_order' => 'date',
      'required_delivery_date' => 'date',
      'shipping_info' => 'varchar(255)',
      'note' => 'text',
      'shared_folder' => 'varchar(255)',
      'id_template' => 'int(8) NULL default NULL',
      'pdf' => 'varchar(255)',
      'is_closed' => 'int(1)',
    ], ['id', 'purchase_sales', 'id_customer', 'id_supplier', 'id_owner', 'id_manager', 'id_workflow', 'id_workflow_step', 'payment_period', 'prepaid_working_hours', 'prepaid_working_hours_period', 'id_currency', 'date_order', 'required_delivery_date', 'id_template', 'is_closed']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('orders');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('orders', 'id_customer', 'customers');
    $this->addForeignKey('orders', 'id_supplier', 'suppliers');
    $this->addForeignKey('orders', 'id_owner', 'users');
    $this->addForeignKey('orders', 'id_manager', 'users');
    $this->addForeignKey('orders', 'id_workflow', 'workflows');
    $this->addForeignKey('orders', 'id_workflow_step', 'workflow_steps');
    $this->addForeignKey('orders', 'id_currency', 'currencies');
    $this->addForeignKey('orders', 'id_template', 'documents_templates');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('orders', 'id_customer');
    $this->dropForeignKey('orders', 'id_supplier');
    $this->dropForeignKey('orders', 'id_owner');
    $this->dropForeignKey('orders', 'id_manager');
    $this->dropForeignKey('orders', 'id_workflow');
    $this->dropForeignKey('orders', 'id_workflow_step');
    $this->dropForeignKey('orders', 'id_currency');
    $this->dropForeignKey('orders', 'id_template');
  }
}