<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Companies: the free-text column `country` is replaced by the lookup `id_country`.
 * Existing values are matched to countries by name, ISO alpha-3 or alpha-2 code.
 */
class Company_0003 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("alter table `companies` add `id_country` int(8) NULL default NULL, add index `id_country` (`id_country`)");

    $this->db->execute("update `companies` c
      inner join `countries` co on (
        lower(trim(c.`country`)) = lower(co.`name`)
        or upper(trim(c.`country`)) = co.`code`
        or upper(trim(c.`country`)) = co.`iso2`
      )
      set c.`id_country` = co.`id`
      where ifnull(c.`country`, '') != ''
    ");

    $this->db->execute("alter table `companies` drop `country`");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("alter table `companies` add `country` varchar(255) NULL default NULL");
    $this->db->execute("update `companies` c inner join `countries` co on co.`id` = c.`id_country` set c.`country` = co.`name`");
    $this->db->execute("alter table `companies` drop `id_country`");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("ALTER TABLE `companies`
      ADD CONSTRAINT `fk_companies_id_country`
      FOREIGN KEY (`id_country`)
      REFERENCES `countries` (`id`)
      ON DELETE RESTRICT
      ON UPDATE RESTRICT;");
  }

  public function downgradeForeignKeys(): void
  {
    $this->db->execute("ALTER TABLE `companies` DROP FOREIGN KEY `fk_companies_id_country`;");
  }
}
