<?php

namespace Hubleto\App\Community\Leads\Models\Migrations;

use Hubleto\Framework\Migration;

class Lead_0005 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("alter table `leads` add `id_company` int(8)");
    $this->db->execute("alter table `leads` add index(`id_company`)");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("alter table `leads` drop `id_company`");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `leads`
      ADD CONSTRAINT `fk__leads__id_company`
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
      DROP FOREIGN KEY `fk__leads__id_company`
    ");
  }
}