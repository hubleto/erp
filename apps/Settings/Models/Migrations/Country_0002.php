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
    $this->db->execute("alter table `countries`
      add `iso2` varchar(2) NULL default NULL,
      add `is_eu` tinyint(1) NOT NULL default 0,
      add `vat_id_prefix` varchar(10) NULL default NULL,
      add `id_currency` int(8) NULL default NULL,
      add `is_active` tinyint(1) NOT NULL default 1,
      add index `iso2` (`iso2`),
      add index `id_currency` (`id_currency`)
    ");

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
    $this->db->execute("alter table `countries` drop `iso2`, drop `is_eu`, drop `vat_id_prefix`, drop `id_currency`, drop `is_active`");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("ALTER TABLE `countries`
      ADD CONSTRAINT `fk_countries_id_currency`
      FOREIGN KEY (`id_currency`)
      REFERENCES `currencies` (`id`)
      ON DELETE SET NULL
      ON UPDATE RESTRICT;");
  }

  public function downgradeForeignKeys(): void
  {
    $this->db->execute("ALTER TABLE `countries` DROP FOREIGN KEY `fk_countries_id_currency`;");
  }
}
