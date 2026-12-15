<?php

namespace Hubleto\App\Community\PriceLists\Models\Migrations;

class Assignment_0001 extends \Hubleto\Framework\Migration
{
  public function upgradeSchema(): void
  {
    $this->dropTable('price_lists_assignments');
    $this->createTable('price_lists_assignments', [
      'id' => 'int(8) primary key auto_increment',
      'id_price_list' => 'int(8) NULL default NULL',
      'id_customer' => 'int(8) NULL default NULL',
      'id_customer_tag' => 'int(8) NULL default NULL',
      'id_country' => 'int(8) NULL default NULL',
      'id_supplier' => 'int(8) NULL default NULL',
      'id_shop' => 'int(8) NULL default NULL',
      'id_cash_register' => 'int(8) NULL default NULL',
      'id_deal' => 'int(8) NULL default NULL',
      'id_project' => 'int(8) NULL default NULL',
      'valid_from' => 'date',
      'valid_to' => 'date',
      'priority' => 'int(255)',
      'is_default_for_target' => 'int(1)',
    ], ['id', 'id_price_list', 'id_customer', 'id_customer_tag', 'id_country', 'id_supplier', 'id_shop', 'id_cash_register', 'id_deal', 'id_project', 'valid_from', 'valid_to', 'priority', 'is_default_for_target']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('price_lists_assignments');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('price_lists_assignments', 'id_price_list', 'price_lists', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_assignments', 'id_customer', 'customers', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_assignments', 'id_customer_tag', 'customer_tags', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_assignments', 'id_country', 'countries', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_assignments', 'id_supplier', 'suppliers', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_assignments', 'id_shop', 'shops', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_assignments', 'id_cash_register', 'cashdesk_cash_registers', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_assignments', 'id_deal', 'deals', onDelete: 'CASCADE');
    $this->addForeignKey('price_lists_assignments', 'id_project', 'projects', onDelete: 'CASCADE');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('price_lists_assignments', 'id_price_list');
    $this->dropForeignKey('price_lists_assignments', 'id_customer');
    $this->dropForeignKey('price_lists_assignments', 'id_customer_tag');
    $this->dropForeignKey('price_lists_assignments', 'id_country');
    $this->dropForeignKey('price_lists_assignments', 'id_supplier');
    $this->dropForeignKey('price_lists_assignments', 'id_shop');
    $this->dropForeignKey('price_lists_assignments', 'id_cash_register');
    $this->dropForeignKey('price_lists_assignments', 'id_deal');
    $this->dropForeignKey('price_lists_assignments', 'id_project');
  }
}
