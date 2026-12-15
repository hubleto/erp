<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Account_0004 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('mails_accounts', 'id_company', 'int(8)', index: true);
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('mails_accounts', 'id_company');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('mails_accounts', 'id_company', 'companies', name: 'fk__mails_accounts__id_company');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('mails_accounts', 'id_company', 'fk__mails_accounts__id_company');
  }
}