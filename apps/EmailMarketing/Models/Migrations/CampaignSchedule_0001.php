<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class CampaignSchedule_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('email_marketing_campaigns_schedule');
    $this->createTable('email_marketing_campaigns_schedule', [
      'id' => 'int(8) primary key auto_increment',
      'id_campaign' => 'int(8) NULL default NULL',
      'day' => 'int(8)',
      'id_email' => 'int(8) NULL default NULL',
    ], ['id', 'id_email', 'id_campaign']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('email_marketing_campaigns_schedule');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('email_marketing_campaigns_schedule', 'id_email', 'email_marketing_emails', name: 'fk__email_marketing_campaigns_schedule__id_email');
    $this->addForeignKey('email_marketing_campaigns_schedule', 'id_campaign', 'email_marketing_campaigns', name: 'fk__email_marketing_campaigns_schedule__id_campaign');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('email_marketing_campaigns_schedule', 'id_email', 'fk__email_marketing_campaigns_schedule__id_email');
    $this->dropForeignKey('email_marketing_campaigns_schedule', 'id_campaign', 'fk__email_marketing_campaigns_schedule__id_campaign');
  }
}