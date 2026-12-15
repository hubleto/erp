<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class Campaign_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('email_marketing_campaigns');
    $this->createTable('email_marketing_campaigns', [
      'id' => 'int(8) primary key auto_increment',
      'title' => 'varchar(255)',
      'target_audience' => 'text',
      'goal' => 'text',
      'notes' => 'text',
      'color' => 'char(10)',
      'id_workflow' => 'int(8) NULL default NULL',
      'id_workflow_step' => 'int(8) NULL default NULL',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
      'is_closed' => 'int(1)',
    ], ['id', 'id_workflow', 'id_workflow_step', 'id_owner', 'id_manager', 'is_closed']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('email_marketing_campaigns');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('email_marketing_campaigns', 'id_workflow', 'workflows', name: 'fk__email_marketing_campaigns__id_workflow');
    $this->addForeignKey('email_marketing_campaigns', 'id_workflow_step', 'workflow_steps', name: 'fk__email_marketing_campaigns__id_workflow_step');
    $this->addForeignKey('email_marketing_campaigns', 'id_owner', 'users', name: 'fk__email_marketing_campaigns__id_owner');
    $this->addForeignKey('email_marketing_campaigns', 'id_manager', 'users', name: 'fk__email_marketing_campaigns__id_manager');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('email_marketing_campaigns', 'id_workflow', 'fk__email_marketing_campaigns__id_workflow');
    $this->dropForeignKey('email_marketing_campaigns', 'id_workflow_step', 'fk__email_marketing_campaigns__id_workflow_step');
    $this->dropForeignKey('email_marketing_campaigns', 'id_owner', 'fk__email_marketing_campaigns__id_owner');
    $this->dropForeignKey('email_marketing_campaigns', 'id_manager', 'fk__email_marketing_campaigns__id_manager');
  }
}