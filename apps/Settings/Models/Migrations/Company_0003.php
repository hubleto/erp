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
    $this->addColumn('companies', 'id_country', 'int(8) NULL default NULL', index: true);

    $this->db->execute('update `companies` c
      inner join `countries` co on (
        lower(trim(c.`country`)) = lower(co.`name`)
        or upper(trim(c.`country`)) = co.`code`
        or upper(trim(c.`country`)) = co.`iso2`
      )
      set c.`id_country` = co.`id`
      where ifnull(c.`country`, \'\') != \'\'');

    $this->dropColumn('companies', 'country');
  }

  public function downgradeSchema(): void
  {
    $this->addColumn('companies', 'country', 'varchar(255) NULL default NULL');
    $this->db->execute('update `companies` c inner join `countries` co on co.`id` = c.`id_country` set c.`country` = co.`name`');
    $this->dropColumn('companies', 'id_country');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('companies', 'id_country', 'countries', name: 'fk_companies_id_country');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('companies', 'id_country', 'fk_companies_id_country');
  }
}
