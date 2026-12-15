<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Account_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('mails_accounts', 'max_attachment_size', 'int(20)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('mails_accounts', 'max_attachment_size');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}