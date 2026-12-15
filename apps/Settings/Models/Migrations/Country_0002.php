<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;
use Hubleto\App\Community\Settings\Models\Country;

/**
 * Countries: ISO alpha-2 code, EU membership, VAT ID prefix, default currency and the active flag.
 */
class Country_0002 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->addColumn('countries', 'iso2', 'varchar(2) NULL default NULL', index: true);
    $this->addColumn('countries', 'is_eu', 'tinyint(1) NOT NULL default 0');
    $this->addColumn('countries', 'vat_id_prefix', 'varchar(10) NULL default NULL');
    $this->addColumn('countries', 'id_currency', 'int(8) NULL default NULL', index: true);
    $this->addColumn('countries', 'is_active', 'tinyint(1) NOT NULL default 1');

    foreach (Country::ISO_ALPHA2 as $alpha3 => $alpha2) {
      $vatIdPrefix = Country::EU_VAT_ID_PREFIXES[$alpha3] ?? null;
      $this->db->execute(
        "update `countries` set `iso2` = ?, `is_eu` = ?, `vat_id_prefix` = ? where `code` = ?",
        [$alpha2, $vatIdPrefix === null ? 0 : 1, $vatIdPrefix, $alpha3]
      );
    }
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('countries', 'iso2');
    $this->dropColumn('countries', 'is_eu');
    $this->dropColumn('countries', 'vat_id_prefix');
    $this->dropColumn('countries', 'id_currency');
    $this->dropColumn('countries', 'is_active');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('countries', 'id_currency', 'currencies', onDelete: 'SET NULL', name: 'fk_countries_id_currency');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('countries', 'id_currency', 'fk_countries_id_currency');
  }
}
