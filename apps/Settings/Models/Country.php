<?php

namespace Hubleto\App\Community\Settings\Models;

use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Db\Column\Boolean;
use Hubleto\Framework\Db\Column\Lookup;

class Country extends \Hubleto\Erp\Model
{
  public string $table = 'countries';
  public bool $readonlyWhileUserActingIsActive = true;
  public string $recordManagerClass = RecordManagers\Country::class;
  public ?string $lookupSqlValue = '{%TABLE%}.name';
  public ?string $lookupUrlDetail = 'settings/countries/{%ID%}';

  /** ISO 3166-1 alpha-2 codes by alpha-3 codes (column `code`). */
  const ISO_ALPHA2 = [
    'ABW' => 'AW', 'AFG' => 'AF', 'AGO' => 'AO', 'AIA' => 'AI', 'ALA' => 'AX', 'ALB' => 'AL', 'AND' => 'AD', 'ARE' => 'AE',
    'ARG' => 'AR', 'ARM' => 'AM', 'ASM' => 'AS', 'ATA' => 'AQ', 'ATF' => 'TF', 'ATG' => 'AG', 'AUS' => 'AU', 'AUT' => 'AT',
    'AZE' => 'AZ', 'BDI' => 'BI', 'BEL' => 'BE', 'BEN' => 'BJ', 'BES' => 'BQ', 'BFA' => 'BF', 'BGD' => 'BD', 'BGR' => 'BG',
    'BHR' => 'BH', 'BHS' => 'BS', 'BIH' => 'BA', 'BLM' => 'BL', 'BLR' => 'BY', 'BLZ' => 'BZ', 'BMU' => 'BM', 'BOL' => 'BO',
    'BRA' => 'BR', 'BRB' => 'BB', 'BRN' => 'BN', 'BTN' => 'BT', 'BVT' => 'BV', 'BWA' => 'BW', 'CAF' => 'CF', 'CAN' => 'CA',
    'CCK' => 'CC', 'CHE' => 'CH', 'CHL' => 'CL', 'CHN' => 'CN', 'CIV' => 'CI', 'CMR' => 'CM', 'COD' => 'CD', 'COG' => 'CG',
    'COK' => 'CK', 'COL' => 'CO', 'COM' => 'KM', 'CPV' => 'CV', 'CRI' => 'CR', 'CUB' => 'CU', 'CUW' => 'CW', 'CXR' => 'CX',
    'CYM' => 'KY', 'CYP' => 'CY', 'CZE' => 'CZ', 'DEU' => 'DE', 'DJI' => 'DJ', 'DMA' => 'DM', 'DNK' => 'DK', 'DOM' => 'DO',
    'DZA' => 'DZ', 'ECU' => 'EC', 'EGY' => 'EG', 'ERI' => 'ER', 'ESH' => 'EH', 'ESP' => 'ES', 'EST' => 'EE', 'ETH' => 'ET',
    'FIN' => 'FI', 'FJI' => 'FJ', 'FLK' => 'FK', 'FRA' => 'FR', 'FRO' => 'FO', 'FSM' => 'FM', 'GAB' => 'GA', 'GBR' => 'GB',
    'GEO' => 'GE', 'GGY' => 'GG', 'GHA' => 'GH', 'GIB' => 'GI', 'GIN' => 'GN', 'GLP' => 'GP', 'GMB' => 'GM', 'GNB' => 'GW',
    'GNQ' => 'GQ', 'GRC' => 'GR', 'GRD' => 'GD', 'GRL' => 'GL', 'GTM' => 'GT', 'GUF' => 'GF', 'GUM' => 'GU', 'GUY' => 'GY',
    'HKG' => 'HK', 'HMD' => 'HM', 'HND' => 'HN', 'HRV' => 'HR', 'HTI' => 'HT', 'HUN' => 'HU', 'IDN' => 'ID', 'IMN' => 'IM',
    'IND' => 'IN', 'IOT' => 'IO', 'IRL' => 'IE', 'IRN' => 'IR', 'IRQ' => 'IQ', 'ISL' => 'IS', 'ISR' => 'IL', 'ITA' => 'IT',
    'JAM' => 'JM', 'JEY' => 'JE', 'JOR' => 'JO', 'JPN' => 'JP', 'KAZ' => 'KZ', 'KEN' => 'KE', 'KGZ' => 'KG', 'KHM' => 'KH',
    'KIR' => 'KI', 'KNA' => 'KN', 'KOR' => 'KR', 'KWT' => 'KW', 'LAO' => 'LA', 'LBN' => 'LB', 'LBR' => 'LR', 'LBY' => 'LY',
    'LCA' => 'LC', 'LIE' => 'LI', 'LKA' => 'LK', 'LSO' => 'LS', 'LTU' => 'LT', 'LUX' => 'LU', 'LVA' => 'LV', 'MAC' => 'MO',
    'MAF' => 'MF', 'MAR' => 'MA', 'MCO' => 'MC', 'MDA' => 'MD', 'MDG' => 'MG', 'MDV' => 'MV', 'MEX' => 'MX', 'MHL' => 'MH',
    'MKD' => 'MK', 'MLI' => 'ML', 'MLT' => 'MT', 'MMR' => 'MM', 'MNE' => 'ME', 'MNG' => 'MN', 'MNP' => 'MP', 'MOZ' => 'MZ',
    'MRT' => 'MR', 'MSR' => 'MS', 'MTQ' => 'MQ', 'MUS' => 'MU', 'MWI' => 'MW', 'MYS' => 'MY', 'MYT' => 'YT', 'NAM' => 'NA',
    'NCL' => 'NC', 'NER' => 'NE', 'NFK' => 'NF', 'NGA' => 'NG', 'NIC' => 'NI', 'NIU' => 'NU', 'NLD' => 'NL', 'NOR' => 'NO',
    'NPL' => 'NP', 'NRU' => 'NR', 'NZL' => 'NZ', 'OMN' => 'OM', 'PAK' => 'PK', 'PAN' => 'PA', 'PCN' => 'PN', 'PER' => 'PE',
    'PHL' => 'PH', 'PLW' => 'PW', 'PNG' => 'PG', 'POL' => 'PL', 'PRI' => 'PR', 'PRK' => 'KP', 'PRT' => 'PT', 'PRY' => 'PY',
    'PSE' => 'PS', 'PYF' => 'PF', 'QAT' => 'QA', 'REU' => 'RE', 'ROU' => 'RO', 'RUS' => 'RU', 'RWA' => 'RW', 'SAU' => 'SA',
    'SDN' => 'SD', 'SEN' => 'SN', 'SGP' => 'SG', 'SGS' => 'GS', 'SHN' => 'SH', 'SJM' => 'SJ', 'SLB' => 'SB', 'SLE' => 'SL',
    'SLV' => 'SV', 'SMR' => 'SM', 'SOM' => 'SO', 'SPM' => 'PM', 'SRB' => 'RS', 'SSD' => 'SS', 'STP' => 'ST', 'SUR' => 'SR',
    'SVK' => 'SK', 'SVN' => 'SI', 'SWE' => 'SE', 'SWZ' => 'SZ', 'SXM' => 'SX', 'SYC' => 'SC', 'SYR' => 'SY', 'TCA' => 'TC',
    'TCD' => 'TD', 'TGO' => 'TG', 'THA' => 'TH', 'TJK' => 'TJ', 'TKL' => 'TK', 'TKM' => 'TM', 'TLS' => 'TL', 'TON' => 'TO',
    'TTO' => 'TT', 'TUN' => 'TN', 'TUR' => 'TR', 'TUV' => 'TV', 'TWN' => 'TW', 'TZA' => 'TZ', 'UGA' => 'UG', 'UKR' => 'UA',
    'UMI' => 'UM', 'URY' => 'UY', 'USA' => 'US', 'UZB' => 'UZ', 'VAT' => 'VA', 'VCT' => 'VC', 'VEN' => 'VE', 'VGB' => 'VG',
    'VIR' => 'VI', 'VNM' => 'VN', 'VUT' => 'VU', 'WLF' => 'WF', 'WSM' => 'WS', 'YEM' => 'YE', 'ZAF' => 'ZA', 'ZMB' => 'ZM',
    'ZWE' => 'ZW',
  ];

  /** Member states of the European Union (alpha-3 codes) and the prefixes of their VAT IDs. */
  const EU_VAT_ID_PREFIXES = [
    'AUT' => 'AT', 'BEL' => 'BE', 'BGR' => 'BG', 'HRV' => 'HR', 'CYP' => 'CY', 'CZE' => 'CZ', 'DNK' => 'DK', 'EST' => 'EE',
    'FIN' => 'FI', 'FRA' => 'FR', 'DEU' => 'DE', 'GRC' => 'EL', 'HUN' => 'HU', 'IRL' => 'IE', 'ITA' => 'IT', 'LVA' => 'LV',
    'LTU' => 'LT', 'LUX' => 'LU', 'MLT' => 'MT', 'NLD' => 'NL', 'POL' => 'PL', 'PRT' => 'PT', 'ROU' => 'RO', 'SVK' => 'SK',
    'SVN' => 'SI', 'ESP' => 'ES', 'SWE' => 'SE',
  ];

  public array $relations = [
    'CURRENCY' => [ self::BELONGS_TO, Currency::class, 'id_currency', 'id' ],
  ];

  /**
   * Describes columns of the model.
   *
   * @return array
   */
  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'name' => (new Varchar($this, $this->translate('Country')))->setRequired()->setDefaultVisible()->setCssClass('font-bold'),
      'code' => (new Varchar($this, $this->translate('ISO code (alpha-3)')))->setRequired()->setDefaultVisible()->setCssClass('badge badge-info'),
      'iso2' => (new Varchar($this, $this->translate('ISO code (alpha-2)')))->setDefaultVisible()->setCssClass('badge'),
      'is_eu' => (new Boolean($this, $this->translate('EU member state')))->setDefaultVisible(),
      'vat_id_prefix' => (new Varchar($this, $this->translate('VAT ID prefix')))->setDefaultVisible(),
      'id_currency' => (new Lookup($this, $this->translate('Default currency'), Currency::class))->setFkOnDelete('SET NULL')->setDefaultVisible(),
      'is_active' => (new Boolean($this, $this->translate('Active')))->setDefaultValue(true)->setDefaultVisible()
        ->setHint($this->translate('Inactive countries are hidden in selections.')),
    ]);
  }

  /**
   * Describes the table of countries.
   *
   * @return \Hubleto\Framework\Description\Table
   */
  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $description = parent::describeTable();

    $description->ui['title'] = $this->translate('Countries');
    $description->ui['addButtonText'] = $this->translate('Add Country');
    $description->ui['showHeader'] = true;
    $description->ui['showFulltextSearch'] = true;
    $description->ui['showColumnSearch'] = true;
    $description->ui['showFooter'] = false;
    $description->ui['orderBy'] = ['field' => 'name', 'direction' => 'asc'];

    $description->addFilter('fCountryActive', [
      'title' => $this->translate('Active'),
      'options' => [
        0 => $this->translate('All'),
        1 => $this->translate('Active'),
        2 => $this->translate('Inactive'),
      ],
      'default' => 0,
    ]);

    $description->addFilter('fCountryEu', [
      'title' => $this->translate('EU'),
      'options' => [
        0 => $this->translate('All'),
        1 => $this->translate('EU member states'),
      ],
      'default' => 0,
    ]);

    return $description;
  }

}
