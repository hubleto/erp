<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Account_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->changeColumn('mails_accounts', 'max_attachment_size', 'max_attachment_size', 'double(14,4)');
    $this->dropIndex('mails_accounts', 'max_attachment_size');
  }

  public function downgradeSchema(): void
  {
    $this->changeColumn('mails_accounts', 'max_attachment_size', 'max_attachment_size', 'int(8)');
    $this->addIndex('mails_accounts', 'max_attachment_size');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}