<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

class Account_0004 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("alter table `mails_accounts` add `id_company` int(8)");
    $this->db->execute("alter table `mails_accounts` add index(`id_company`)");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("alter table `mails_accounts` drop `id_company`");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `mails_accounts`
      ADD CONSTRAINT `fk__mails_accounts__id_company`
      FOREIGN KEY (`id_company`)
      REFERENCES `companies` (`id`)
      ON DELETE RESTRICT
      ON UPDATE RESTRICT
    ");
  }

  public function downgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `deals`
      DROP FOREIGN KEY `fk__mails_accounts__id_company`
    ");
  }
}