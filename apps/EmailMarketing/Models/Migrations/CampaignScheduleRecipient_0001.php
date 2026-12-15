<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class CampaignScheduleRecipient_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('email_marketing_campaigns_schedule_recipients');
    $this->createTable('email_marketing_campaigns_schedule_recipients', [
      'id' => 'int(8) primary key auto_increment',
      'id_campaign_schedule' => 'int(8) NULL default NULL',
      'id_recipient' => 'int(8) NULL default NULL',
      'id_mail' => 'int(8) NULL default NULL',
    ], ['id', 'id_campaign_schedule', 'id_recipient', 'id_mail']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('email_marketing_campaigns_schedule_recipients');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('email_marketing_campaigns_schedule_recipients', 'id_campaign_schedule', 'email_marketing_campaigns_schedule', name: 'fk__email_marketing_campaigns_schedule_recipients__1');
    $this->addForeignKey('email_marketing_campaigns_schedule_recipients', 'id_recipient', 'email_marketing_recipients', name: 'fk__email_marketing_campaigns_schedule_recipients__id_recipient');
    $this->addForeignKey('email_marketing_campaigns_schedule_recipients', 'id_mail', 'mails', name: 'fk__email_marketing_campaigns_schedule_recipients__id_mail');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('email_marketing_campaigns_schedule_recipients', 'id_campaign_schedule', 'fk__email_marketing_campaigns_schedule_recipients__1');
    $this->dropForeignKey('email_marketing_campaigns_schedule_recipients', 'id_recipient', 'fk__email_marketing_campaigns_schedule_recipients__id_recipient');
    $this->dropForeignKey('email_marketing_campaigns_schedule_recipients', 'id_mail', 'fk__email_marketing_campaigns_schedule_recipients__id_mail');
  }
}