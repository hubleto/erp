<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class CampaignTag_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('email_marketing_campaign_tags');
    $this->createTable('email_marketing_campaign_tags', [
      'id' => 'int(8) primary key auto_increment',
      'id_campaign' => 'int(8) NULL default NULL',
      'id_tag' => 'int(8) NULL default NULL',
    ], ['id', 'id_campaign', 'id_tag']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('email_marketing_campaign_tags');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('email_marketing_campaign_tags', 'id_campaign', 'email_marketing_campaigns', name: 'fk__email_marketing_campaign_tags__id_campaign');
    $this->addForeignKey('email_marketing_campaign_tags', 'id_tag', 'email_marketing_tags', name: 'fk__email_marketing_campaign_tags__id_tag');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('email_marketing_campaign_tags', 'id_campaign', 'fk__email_marketing_campaign_tags__id_campaign');
    $this->dropForeignKey('email_marketing_campaign_tags', 'id_tag', 'fk__email_marketing_campaign_tags__id_tag');
  }
}