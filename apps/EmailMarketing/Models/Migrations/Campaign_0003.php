<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class Campaign_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('email_marketing_campaigns', 'type', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('email_marketing_campaigns', 'type');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}