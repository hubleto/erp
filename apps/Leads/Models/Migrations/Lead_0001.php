<?php

namespace Hubleto\App\Community\Leads\Models\Migrations;

use Hubleto\Framework\Migration;

class Lead_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('leads');
    $this->createTable('leads', [
      'id' => 'int(8) primary key auto_increment',
      'title' => 'varchar(255)',
      'id_customer' => 'int(8) NULL default NULL',
      'id_contact' => 'int(8) NULL default NULL',
      'price' => 'decimal(14, 4)',
      'id_currency' => 'int(8) NULL default NULL',
      'score' => 'int(255)',
      'date_expected_close' => 'date',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
      'id_team' => 'int(8) NULL default NULL',
      'date_created' => 'datetime',
      'lost_reason' => 'int(8) NULL default NULL',
      'shared_folder' => 'varchar(255)',
      'note' => 'text',
      'id_workflow' => 'int(8) NULL default NULL',
      'id_workflow_step' => 'int(8) NULL default NULL',
      'source_channel' => 'int(255)',
      'is_closed' => 'int(1)',
    ], ['id', 'id_customer', 'id_contact', 'id_currency', 'score', 'date_expected_close', 'id_owner', 'id_manager', 'id_team', 'date_created', 'lost_reason', 'id_workflow', 'id_workflow_step', 'source_channel', 'is_closed']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('leads');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('leads', 'id_customer', 'customers');
    $this->addForeignKey('leads', 'id_contact', 'contacts');
    $this->addForeignKey('leads', 'id_currency', 'currencies');
    $this->addForeignKey('leads', 'id_owner', 'users');
    $this->addForeignKey('leads', 'id_manager', 'users');
    $this->addForeignKey('leads', 'id_team', 'teams');
    $this->addForeignKey('leads', 'lost_reason', 'lead_lost_reasons');
    $this->addForeignKey('leads', 'id_workflow', 'workflows');
    $this->addForeignKey('leads', 'id_workflow_step', 'workflow_steps');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('leads', 'id_customer');
    $this->dropForeignKey('leads', 'id_contact');
    $this->dropForeignKey('leads', 'id_currency');
    $this->dropForeignKey('leads', 'id_owner');
    $this->dropForeignKey('leads', 'id_manager');
    $this->dropForeignKey('leads', 'id_team');
    $this->dropForeignKey('leads', 'lost_reason');
    $this->dropForeignKey('leads', 'id_workflow');
    $this->dropForeignKey('leads', 'id_workflow_step');
  }
}