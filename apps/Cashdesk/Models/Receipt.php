<?php

namespace Hubleto\App\Community\Cashdesk\Models;


use Hubleto\App\Community\Cashdesk\Loader as CashdeskApp;
use Hubleto\Erp\Model;
use Hubleto\Framework\Db\Column\DateTime;
use Hubleto\Framework\Db\Column\Date;
use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Decimal;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Contacts\Models\Contact;
use Hubleto\App\Community\Deals\Models\Deal;
use Hubleto\App\Community\Leads\Models\Lead;
use Hubleto\App\Community\Products\Services\PriceCalculator;
use Hubleto\App\Community\Settings\Models\Country;
use Hubleto\Framework\Description\Input;
use Hubleto\Framework\Description\Table;
use Hubleto\Framework\Helper;

use Hubleto\App\Community\Settings\Models\Company;
use Hubleto\App\Community\Workflow\Models\Workflow;
use Hubleto\App\Community\Workflow\Models\WorkflowStep;
use Hubleto\Erp\Interfaces\PriceCalculatorInterface;

class Receipt extends Model
{
  public bool $isExtendableByCustomColumns = true;

  public string $table = 'cashdesk_receipts';
  public string $recordManagerClass = RecordManagers\Receipt::class;
  public ?string $lookupSqlValue = '{%TABLE%}.number';
  public ?string $lookupUrlDetail = 'cashdesk/receipts/{%ID%}';
  public ?string $lookupUrlAdd = 'cashdesk/receipts/add';

  public array $relations = [
    'COMPANY' => [ self::BELONGS_TO, Company::class, 'id_company', 'id' ],
    'CASH_REGISTER' => [ self::BELONGS_TO, CashRegister::class, 'id_cash_register', 'id' ],
    'ITEMS' => [ self::HAS_MANY, ReceiptItem::class, 'id_receipt', 'id' ],
    'WORKFLOW' => [ self::BELONGS_TO, Workflow::class, 'id_workflow', 'id' ],
    'WORKFLOW_STEP' => [ self::BELONGS_TO, WorkflowStep::class, 'id_workflow_step', 'id' ],
  ];

  public function describeColumns(): array
  {
    return array_merge([
      'number' => (new Varchar($this, $this->translate('Number')))->setRequired()->setDefaultVisible(),
      'id_company' => new Lookup($this, $this->translate("Company"), Company::class)->setRequired()->setDefaultVisible(),
      'id_cash_register' => new Lookup($this, $this->translate("Cash register"), CashRegister::class)->setRequired()->setDefaultVisible(),
      'total_price_excl_vat' => (new Decimal($this, $this->translate('Total price excl. VAT')))->setDefaultVisible()->setUnit('€'),
      'total_price_incl_vat' => (new Decimal($this, $this->translate('Total price incl. VAT')))->setDefaultVisible()->setUnit('€'),
      'created' => (new DateTime($this, $this->translate('Created')))->setDefaultVisible()->setDefaultValue(date("Y-m-d H:i:s", strtotime("+14 days"))),
      'sent_to_cash_register' => (new DateTime($this, $this->translate('Sent to cash register')))->setDefaultVisible()->setDefaultValue(date("Y-m-d H:i:s", strtotime("+14 days"))),
      'id_workflow' => (new Lookup($this, $this->translate('Workflow'), Workflow::class))->setReadonly(),
      'id_workflow_step' => (new Lookup($this, $this->translate('Workflow step'), WorkflowStep::class))->setDefaultVisible()->setReadonly(),
    ], parent::describeColumns());
  }

  /**
   * Describes the form. New receipts start in the first step of the default workflow of receipts.
   *
   * @return \Hubleto\Framework\Description\Form
   */
  public function describeForm(): \Hubleto\Framework\Description\Form
  {
    $description = parent::describeForm();

    if ($this->appManager()->isAppInstalled('Hubleto\App\Community\Workflow')) {
      /** @var Workflow */
      $mWorkflow = $this->getModel(Workflow::class);
      $description->defaultValues = $mWorkflow->applyDefaultWorkflow($description->defaultValues ?? [], 'receipts');
    }

    return $description;
  }

  public function describeTable(): Table
  {
    $description = parent::describeTable();
    $description->ui['title'] = '';
    $description->ui['addButtonText'] = $this->translate('Add receipt');
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);
    return $description;
  }

  /**
   * [Description for getPriceCalculatorService]
   *
   * @return PriceCalculatorInterface
   * 
   */
  public function getPriceCalculatorService(): PriceCalculatorInterface
  {
    $priceCalculatorService = $this->config()->forApp(CashdeskApp::class)->getAsString('priceCalculatorService');

    if (!empty($priceCalculatorService) && class_exists($priceCalculatorService)) {
      /** @var PriceCalculatorInterface */
      $calculator = $this->getService($priceCalculatorService);
    } else {
      /** @var PriceCalculatorInterface */
      $calculator = $this->getService(PriceCalculator::class);
    }

    return $calculator;
  }

}
