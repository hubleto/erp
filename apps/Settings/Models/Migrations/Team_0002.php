<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;

class Team_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("alter table `teams` add `id_company` int(8)");
    $this->db->execute("alter table `teams` add index(`id_company`)");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("alter table `teams` drop `id_company`");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `teams`
      ADD CONSTRAINT `fk__teams__id_company`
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
      DROP FOREIGN KEY `fk__teams__id_company`
    ");
  }
}