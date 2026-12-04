<?php

namespace Hubleto\App\Community\Customers\Models\Migrations;

use Hubleto\Framework\Migration;

class Customer_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("alter table `customers` add `id_company` int(8)");
    $this->db->execute("alter table `customers` add index(`id_company`)");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("alter table `customers` drop `id_company`");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `customers`
      ADD CONSTRAINT `fk__customers__id_company`
      FOREIGN KEY (`id_company`)
      REFERENCES `companies` (`id`)
      ON DELETE RESTRICT
      ON UPDATE RESTRICT
    ");
  }

  public function downgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `customers`
      DROP FOREIGN KEY `fk__customers__id_company`
    ");
  }
}