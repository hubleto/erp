<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class Email_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('email_marketing_emails');
    $this->createTable('email_marketing_emails', [
      'id' => 'int(8) primary key auto_increment',
      'uid' => 'varchar(255)',
      'name' => 'varchar(255)',
      'utm_source' => 'varchar(255)',
      'utm_campaign' => 'varchar(255)',
      'utm_term' => 'varchar(255)',
      'utm_content' => 'varchar(255)',
      'target_audience' => 'text',
      'goal' => 'text',
      'notes' => 'text',
      'shared_folder' => 'varchar(255)',
      'color' => 'char(10)',
      'id_sender_account' => 'int(8) NULL default NULL',
      'mail_subject' => 'varchar(255)',
      'mail_body' => 'text',
      'reply_to' => 'varchar(255)',
      'id_workflow' => 'int(8) NULL default NULL',
      'id_workflow_step' => 'int(8) NULL default NULL',
      'id_owner' => 'int(8) NULL default NULL',
      'id_manager' => 'int(8) NULL default NULL',
      'shared_with' => 'text',
      'is_approved' => 'int(1)',
      'is_closed' => 'int(1)',
      'datetime_created' => 'datetime',
      'id_launched_by' => 'int(8) NULL default NULL',
      'datetime_launched' => 'datetime',
    ], ['id', 'id_sender_account', 'id_workflow', 'id_workflow_step', 'id_owner', 'id_manager', 'is_approved', 'is_closed', 'datetime_created', 'id_launched_by', 'datetime_launched']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('email_marketing_emails');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('email_marketing_emails', 'id_sender_account', 'mails_accounts', name: 'fk__email_marketing_emails__id_sender_account');
    $this->addForeignKey('email_marketing_emails', 'id_workflow', 'workflows', name: 'fk__email_marketing_emails__id_workflow');
    $this->addForeignKey('email_marketing_emails', 'id_workflow_step', 'workflow_steps', name: 'fk__email_marketing_emails__id_workflow_step');
    $this->addForeignKey('email_marketing_emails', 'id_owner', 'users', name: 'fk__email_marketing_emails__id_owner');
    $this->addForeignKey('email_marketing_emails', 'id_manager', 'users', name: 'fk__email_marketing_emails__id_manager');
    $this->addForeignKey('email_marketing_emails', 'id_launched_by', 'users', name: 'fk__email_marketing_emails__id_launched_by');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('email_marketing_emails', 'id_sender_account', 'fk__email_marketing_emails__id_sender_account');
    $this->dropForeignKey('email_marketing_emails', 'id_workflow', 'fk__email_marketing_emails__id_workflow');
    $this->dropForeignKey('email_marketing_emails', 'id_workflow_step', 'fk__email_marketing_emails__id_workflow_step');
    $this->dropForeignKey('email_marketing_emails', 'id_owner', 'fk__email_marketing_emails__id_owner');
    $this->dropForeignKey('email_marketing_emails', 'id_manager', 'fk__email_marketing_emails__id_manager');
    $this->dropForeignKey('email_marketing_emails', 'id_launched_by', 'fk__email_marketing_emails__id_launched_by');
  }
}