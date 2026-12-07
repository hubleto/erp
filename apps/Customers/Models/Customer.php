<?php

namespace Hubleto\App\Community\Customers\Models;

use Hubleto\Erp\Model;
use Hubleto\Framework\Db\Column\Boolean;
use Hubleto\Framework\Db\Column\Date;
use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Text;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Db\Column\Json;
use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Contacts\Models\Contact;
use Hubleto\App\Community\Deals\Models\Deal;
use Hubleto\App\Community\Leads\Models\Lead;
use Hubleto\App\Community\Settings\Models\Company;
use Hubleto\App\Community\Settings\Models\Country;
use Hubleto\Framework\Db\Column\Virtual;
use Hubleto\Framework\Description\Input;
use Hubleto\Framework\Description\Table;
use Hubleto\Framework\Helper;

class Customer extends Model
{
  public bool $isExtendableByCustomColumns = true;

  public string $table = 'customers';
  public string $recordManagerClass = RecordManagers\Customer::class;
  public ?string $lookupSqlValue = 'if({%TABLE%}.identifier != "", {%TABLE%}.identifier, {%TABLE%}.name)';
  public ?string $lookupUrlDetail = 'customers/{%ID%}';
  public ?string $lookupUrlAdd = 'customers/add';

  public array $relations = [
    'CONTACTS' => [ self::HAS_MANY, Contact::class, 'id_customer' ],
    'COUNTRY' => [ self::HAS_ONE, Country::class, 'id', 'id_country' ],
    'OWNER' => [ self::BELONGS_TO, User::class, 'id_owner', 'id' ],
    'MANAGER' => [ self::BELONGS_TO, User::class, 'id_manager', 'id' ],
    'COMPANY' => [ self::BELONGS_TO, Company::class, 'id_company', 'id' ],
    'ACTIVITIES' => [ self::HAS_MANY, CustomerActivity::class, 'id_customer', 'id' ],
    'DOCUMENTS' => [ self::HAS_MANY, CustomerDocument::class, 'id_customer', 'id'],
    'TAGS' => [ self::HAS_MANY, CustomerTag::class, 'id_customer', 'id' ],
    'LEADS' => [ self::HAS_MANY, Lead::class, 'id_customer', 'id'],
    'DEALS' => [ self::HAS_MANY, Deal::class, 'id_customer', 'id'],
  ];

  public function describeColumns(): array
  {
    return array_merge([
      'name' => (new Varchar($this, $this->translate('Customer')))->setRequired()->setDefaultVisible(),
      'identifier' => (new Varchar($this, $this->translate('Identifier')))->setCssClass('font-bold')->setDefaultVisible(),
      'street_line_1' => (new Varchar($this, $this->translate('Street Line 1'))),
      'street_line_2' => (new Varchar($this, $this->translate('Street Line 2'))),
      'region' => (new Varchar($this, $this->translate('Region'))),
      'city' => (new Varchar($this, $this->translate('City')))->setDefaultVisible(),
      'postal_code' => (new Varchar($this, $this->translate('Postal Code'))),
      'id_country' => (new Lookup($this, $this->translate('Country'), Country::class)),
      'vat_id' => (new Varchar($this, $this->translate('VAT ID'))),
      'company_id' => (new Varchar($this, $this->translate('Company ID')))->setRequired()->setDefaultVisible(),
      'tax_id' => (new Varchar($this, $this->translate('Tax ID'))),
      'note' => (new Text($this, $this->translate('Notes')))->setDefaultVisible(),
      'date_created' => (new Date($this, $this->translate('Date Created')))->setReadonly()->setRequired()->setDefaultValue(date("Y-m-d")),
      'is_active' => (new Boolean($this, $this->translate('Active')))->setDefaultValue(false)->setDefaultVisible()->setDefaultValue(1)->setYesText($this->translate('Active'))->setNoText(''),
      'id_owner' => (new Lookup($this, $this->translate('Owner'), User::class))->setReactComponent('InputUserSelect')->setRequired()->setDefaultValue($this->authProvider()->getUserId())->setDefaultVisible(),
      'id_manager' => new Lookup($this, $this->translate('Manager'), User::class)->setReactComponent('InputUserSelect')->setRequired()->setDefaultValue($this->authProvider()->getUserId())->setDefaultVisible(),
      'id_company' => new Lookup($this, $this->translate('Company'), Company::class)->setRequired()->setDefaultValue($this->authProvider()->getUser()['id_active_company']),
      'shared_with' => new Json($this, $this->translate('Shared with'))->setReactComponent('InputSharedWith')->setTableCellRenderer('TableCellRendererSharedWith'),
      'shared_folder' => new Varchar($this, $this->translate("Shared folder (online document storage)"))->setCssClass('text-violet-800'),
      'virt_tags' => (new Virtual($this, $this->translate('Tags')))->setDefaultVisible()
        ->setProperty('sql', "
          SELECT
            GROUP_CONCAT(DISTINCT customer_tags.name ORDER BY customer_tags.name SEPARATOR ', ')
          FROM `cross_customer_tags`
          INNER JOIN `customer_tags` ON `customer_tags`.`id` = `cross_customer_tags`.`id_tag`
          WHERE `cross_customer_tags`.`id_customer` = `customers`.`id`
        "),

    ], parent::describeColumns());
  }

  public function indexes(array $indexes = []): array
  {
    return parent::indexes([
      "name" => [
        "type" => "unique",
        "columns" => [
          "name" => [
            "order" => "asc",
          ],
        ],
      ],
      "company_id" => [
        "type" => "unique",
        "columns" => [
          "company_id" => [
            "order" => "asc",
          ],
        ],
      ],
    ]);
  }

  public function describeInput(string $columnName): Input
  {
    $description = parent::describeInput($columnName);
    switch ($columnName) {
      case 'shared_folder':
        $description
          ->setReactComponent('InputHyperlink')
          ->setHint($this->translate('Link to shared folder (online storage) with related documents'))
        ;
        break;
    }
    return $description;
  }

  public function describeTable(): Table
  {
    $description = parent::describeTable();
    $description->ui['title'] = ''; //$this->translate('Customers');
    $description->ui['addButtonText'] = $this->translate('Add Customer');
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);

    $description->addFilter('fCustomerActive', [
      'title' => $this->translate('Active'),
      'options' => [ 0 => $this->translate('Active'), 1 => $this->translate('Non-active') ],
      // 'default' => 0,
    ]);

    $fTagColors = [];
    $fTagOptions = [];
    foreach ($this->getModel(Tag::class)->record->get() as $value) {
      $fTagColors[$value->id] = $value->color;
      $fTagOptions[$value->id] = $value->name;
    }
    $description->addFilter('fTag', [
      'title' => $this->translate('Tag'),
      'type' => 'multipleSelectButtons',
      'colors' => $fTagColors,
      'options' => $fTagOptions,
    ]);

    return $description;
  }

  public function getRelationsIncludedInLoadTableData(): array|null
  {
    return ['TAGS', 'TAGS.TAG'];
  }

  public function getMaxReadLevelForLoadTableData(): int
  {
    return 2;
  }

  public function onAfterUpdate(array $originalRecord, array $savedRecord): array
  {
    $savedRecord = parent::onAfterUpdate($originalRecord, $savedRecord);

    if (isset($savedRecord["TAGS"])) {
      $helper = $this->getService(Helper::class);
      $helper->deleteTags(
        array_column($savedRecord["TAGS"], "id"),
        $this->getModel("Hubleto/App/Community/Customers/Models/CustomerTag"),
        "id_customer",
        $savedRecord["id"]
      );
    }
    return $savedRecord;
  }

  public function getNewRecordDataFromString(string $text): array
  {
    return [
      'name' => $text,
    ];
  }

  /**
   * [Description for getAiAssistantContext]
   *
   * @param int $sensitivityLevel
   * @param int $recordId
   * 
   * @return array
   * 
   */
  public function getAiAssistantContext(int $sensitivityLevel, int $recordId): array
  {
    $customer = $this->record->prepareReadQuery()->where('customers.id', $recordId)->first();

    if (!$customer) return [];

    switch ($sensitivityLevel) {
      case 0:
      default:
        return ['name' => $customer->name];
      break;
      case 1:
        return [
          'name' => $customer->name,
          'vat_id' => $customer->vat_id,
          'company_id' => $customer->company_id,
          'tax_id' => $customer->tax_id,
        ];
      break;
      case 2:
        return [
          'name' => $customer->name,
          'vat_id' => $customer->vat_id,
          'company_id' => $customer->company_id,
          'tax_id' => $customer->tax_id,
          'street_line_1' => $customer->street_line_1,
          'street_line_2' => $customer->street_line_2,
          'region' => $customer->region,
          'city' => $customer->city,
          'postal_code' => $customer->postal_code,
          'note' => $customer->note,
        ];
      break;
    }
  }

}
