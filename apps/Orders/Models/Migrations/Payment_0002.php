<?php

namespace Hubleto\App\Community\Orders\Models\Migrations;

use Hubleto\Framework\Migration;

class Payment_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("alter table `orders_payments` add `id_company` int(8)");
    $this->db->execute("alter table `orders_payments` add index(`id_company`)");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("alter table `orders_payments` drop `id_company`");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `orders_payments`
      ADD CONSTRAINT `fk__orders_payments__id_company`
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
      DROP FOREIGN KEY `fk__orders_payments__id_company`
    ");
  }
}