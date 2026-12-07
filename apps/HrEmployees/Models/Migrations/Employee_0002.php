<?php

namespace Hubleto\App\Community\HrEmployees\Models\Migrations;

use Hubleto\Framework\Migration;

class Employee_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("alter table `hr_employees` add `id_company` int(8)");
    $this->db->execute("alter table `hr_employees` add index(`id_company`)");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("alter table `hr_employees` drop `id_company`");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `hr_employees`
      ADD CONSTRAINT `fk__hr_employees__id_company`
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
      DROP FOREIGN KEY `fk__hr_employees__id_company`
    ");
  }
}