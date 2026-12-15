<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class Recipient_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('email_marketing_recipients', 'date_added', 'date');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('email_marketing_recipients', 'date_added');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}