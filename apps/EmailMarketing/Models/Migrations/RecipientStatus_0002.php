<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class RecipientStatus_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('email_marketing_recipient_statuses', 'id_campaign', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('email_marketing_recipient_statuses', 'id_campaign');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('email_marketing_recipient_statuses', 'id_campaign', 'email_marketing_campaigns', name: 'fk__email_marketing_recipient_statuses__id_campaign');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('email_marketing_recipient_statuses', 'id_campaign', 'fk__email_marketing_recipient_statuses__id_campaign');
  }

}