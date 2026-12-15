<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class Campaign_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('email_marketing_campaigns', 'shared_with', 'text');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('email_marketing_campaigns', 'shared_with');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}