<?php

namespace Hubleto\App\Community\PriceLists\Models\Migrations;

use Hubleto\Framework\Migration;

class PriceList_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("alter table `price_lists` add `id_company` int(8)");
    $this->db->execute("alter table `price_lists` add index(`id_company`)");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("alter table `price_lists` drop `id_company`");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `price_lists`
      ADD CONSTRAINT `fk__price_lists__id_company`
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
      DROP FOREIGN KEY `fk__price_lists__id_company`
    ");
  }
}