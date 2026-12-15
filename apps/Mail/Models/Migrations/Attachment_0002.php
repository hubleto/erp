<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Attachment_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('mails_attachments', 'size', 'int(20)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('mails_attachments', 'size');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}