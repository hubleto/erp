<?php

namespace Hubleto\App\Community\EmailMarketing\Models\Migrations;

use Hubleto\Framework\Migration;

class Email_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('email_marketing_emails', 'title', 'varchar(255)');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('email_marketing_emails', 'title');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}