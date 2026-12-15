<?php

namespace Hubleto\App\Community\PriceLists\Models\Migrations;

class PriceList_0001 extends \Hubleto\Framework\Migration
{
  public function upgradeSchema(): void
  {
    $this->dropTable('price_lists');
    $this->createTable('price_lists', [
      'id' => 'int(8) primary key auto_increment',
      'code' => 'varchar(255)',
      'name' => 'varchar(255)',
      'description' => 'text',
      'type' => 'int(255)',
      'status' => 'int(255)',
      'id_currency' => 'int(8) NULL default NULL',
      'prices_include_vat' => 'int(1)',
      'basis' => 'int(255)',
      'id_parent_price_list' => 'int(8) NULL default NULL',
      'derive_method' => 'int(255)',
      'derive_value' => 'decimal(14, 4)',
      'rounding_policy' => 'int(255)',
      'rounding_step' => 'decimal(14, 4)',
      'rounding_ending' => 'decimal(14, 4)',
      'valid_from' => 'date',
      'valid_to' => 'date',
      'priority' => 'int(255)',
      'is_default' => 'int(1)',
      'id_workflow' => 'int(8) NULL default NULL',
      'id_workflow_step' => 'int(8) NULL default NULL',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
      'shared_with' => 'text',
      'note' => 'text',
    ], ['id', 'type', 'status', 'id_currency', 'prices_include_vat', 'basis', 'id_parent_price_list', 'derive_method', 'rounding_policy', 'valid_from', 'valid_to', 'priority', 'is_default', 'id_workflow', 'id_workflow_step', 'id_owner', 'id_manager']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('price_lists');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('price_lists', 'id_currency', 'currencies');
    $this->addForeignKey('price_lists', 'id_parent_price_list', 'price_lists', onDelete: 'SET NULL');
    $this->addForeignKey('price_lists', 'id_workflow', 'workflows', onDelete: 'SET NULL');
    $this->addForeignKey('price_lists', 'id_workflow_step', 'workflow_steps', onDelete: 'SET NULL');
    $this->addForeignKey('price_lists', 'id_owner', 'users', onDelete: 'SET NULL');
    $this->addForeignKey('price_lists', 'id_manager', 'users', onDelete: 'SET NULL');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('price_lists', 'id_currency');
    $this->dropForeignKey('price_lists', 'id_parent_price_list');
    $this->dropForeignKey('price_lists', 'id_workflow');
    $this->dropForeignKey('price_lists', 'id_workflow_step');
    $this->dropForeignKey('price_lists', 'id_owner');
    $this->dropForeignKey('price_lists', 'id_manager');
  }
}
