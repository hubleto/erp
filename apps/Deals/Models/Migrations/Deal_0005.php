<?php

namespace Hubleto\App\Community\Deals\Models\Migrations;

use Hubleto\Framework\Migration;

class Deal_0005 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("alter table `deals` add `id_company` int(8)");
    $this->db->execute("alter table `deals` add index(`id_company`)");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("alter table `deals` drop `id_company`");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `deals`
      ADD CONSTRAINT `fk__deals__id_company`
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
      DROP FOREIGN KEY `fk__deals__id_company`
    ");
  }
}