<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Mail_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('mails', 'in_reply_to', 'varchar(255)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('mails', 'in_reply_to');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}