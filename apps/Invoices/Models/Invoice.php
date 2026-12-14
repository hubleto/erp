<?php

namespace Hubleto\App\Community\Invoices\Models;

use Hubleto\App\Community\Invoices\Loader as InvoicesApp;

use Hubleto\Framework\Db\Column\Date;
use Hubleto\Framework\Db\Column\Currency;
use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Text;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Db\Column\Integer;
use Hubleto\Framework\Db\Column\File;
use Hubleto\Framework\Db\Column\Virtual;
use Hubleto\Framework\Db\Column\Boolean;

use Hubleto\App\Community\Customers\Models\Customer;

use Hubleto\App\Community\Workflow\Models\Workflow;
use Hubleto\App\Community\Workflow\Models\WorkflowStep;
use Hubleto\App\Community\Documents\Generator;
use Hubleto\App\Community\Settings\Models\Currency as CurrencyModel;
use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Documents\Models\Template;
use Hubleto\App\Community\Documents\Models\Document;
use Hubleto\App\Community\Suppliers\Models\Supplier;
use Hubleto\Framework\Helper;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Label\LabelAlignment;
use Endroid\QrCode\Label\Font\OpenSans;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Hubleto\App\Community\Invoices\Services\PriceCalculator;
use Hubleto\Erp\Interfaces\PriceCalculatorInterface;

class Invoice extends \Hubleto\Erp\Model {

  const TYPE_PROFORMA = 1;
  const TYPE_ADVANCE = 2;
  const TYPE_STANDARD = 3;
  const TYPE_CREDIT_NOTE = 4;
  const TYPE_DEBIT_NOTE = 5;

  const TYPES = [
    self::TYPE_PROFORMA => 'Proforma',
    self::TYPE_ADVANCE => 'Advance',
    self::TYPE_STANDARD => 'Standard',
    self::TYPE_CREDIT_NOTE => 'Credit Note',
    self::TYPE_DEBIT_NOTE => 'Debit Note',
  ];

  const INBOUND_INVOICE = 1;
  const OUTBOUND_INVOICE = 2;

  public string $table = 'invoices';
  public ?string $lookupSqlValue = '{%TABLE%}.number';
  public string $recordManagerClass = RecordManagers\Invoice::class;

  /** Invoices are read only in the company of their invoicing profile (see \Hubleto\Erp\Model::$companyThroughRelation). */
  public ?string $companyThroughRelation = 'PROFILE';
  public ?string $lookupUrlAdd = 'invoices/add';
  public ?string $lookupUrlDetail = 'invoices/{%ID%}';

  public array $relations = [
    'CUSTOMER' => [ self::BELONGS_TO, Customer::class, "id_customer" ],
    'SUPPLIER' => [ self::HAS_ONE, Supplier::class, 'id', 'id_supplier'],
    'PAYMENT_METHOD' => [ self::BELONGS_TO, PaymentMethod::class, "id_payment_method" ],
    'PROFILE' => [ self::BELONGS_TO, Profile::class, "id_profile" ],
    'ISSUED_BY' => [ self::BELONGS_TO, User::class, "id_issued_by" ],
    'CURRENCY' => [ self::HAS_ONE, CurrencyModel::class, 'id', 'id_currency'],
    'WORKFLOW' => [ self::HAS_ONE, Workflow::class, 'id', 'id_workflow'],
    'WORKFLOW_STEP' => [ self::HAS_ONE, WorkflowStep::class, 'id', 'id_workflow_step'],
    'TEMPLATE' => [ self::HAS_ONE, Template::class, 'id', 'id_template'],
    'DOCUMENT' => [ self::HAS_ONE, Document::class, 'id', 'id_document'],

    'ITEMS' => [ self::HAS_MANY, Item::class, "id_invoice", "id" ],
    'PAYMENTS' => [ self::HAS_MANY, Payment::class, "id_invoice", "id" ],
  ];

  /**
   * [Description for describeColumns]
   *
   * @return array
   *
   */
  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'inbound_outbound' => (new Integer($this, $this->translate('Inbound / outbound')))->setEnumValues([
        self::INBOUND_INVOICE => $this->translate('Inbound invoice'),
        self::OUTBOUND_INVOICE => $this->translate('Outbound invoice'),
      ])->setEnumCssClasses([
        self::INBOUND_INVOICE => 'bg-lime-50 text-slate-700',
        self::OUTBOUND_INVOICE => 'bg-yellow-50 text-slate-700',
      ])->setDefaultValue(self::OUTBOUND_INVOICE)->setDefaultVisible(),
      'id_profile' => (new Lookup($this, $this->translate('Invoicing profile'), Profile::class))->setDefaultVisible(),
      'id_issued_by' => (new Lookup($this, $this->translate('Issued by'), User::class))
        ->setReactComponent('InputUserSelect')
        ->setDefaultVisible()
        ->setDefaultValue($this->authProvider()->getUserId())
      ,
      'id_payment_method' => (new Lookup($this, $this->translate('Payment method'), PaymentMethod::class)),

      // used for outbound invoices
      'id_customer' => (new Lookup($this, $this->translate('Customer'), Customer::class))->setDefaultVisible(),

      // used for inbound invoices
      'id_supplier' => (new Lookup($this, $this->translate('Supplier'), Supplier::class))->setDefaultVisible(),

      'type' => (new Integer($this, $this->translate('Type')))->setEnumValues(array_map(fn($v) => $this->translate($v), self::TYPES))->setRequired()->setDefaultValue(self::TYPE_STANDARD)->setDefaultVisible()->setEnumCssClasses([
        self::TYPE_PROFORMA => 'bg-blue-50 text-slate-700',
        self::TYPE_ADVANCE => 'bg-lime-50 text-slate-700',
        self::TYPE_STANDARD => 'bg-green-50 text-slate-700',
        self::TYPE_CREDIT_NOTE => 'bg-orange-50 text-slate-700',
        self::TYPE_DEBIT_NOTE => 'bg-violet-50 text-slate-700',
      ]),
      'number' => (new Varchar($this, $this->translate('Number')))->setDefaultVisible()->setHint($this->translate('Leave empty to generate automatically.')),
      'number_external' => (new Varchar($this, $this->translate('External number')))->setDefaultVisible(),
      'description_before' => (new Text($this, $this->translate('We charge you for...'))),
      'description_after' => (new Text($this, $this->translate('Additional notes for customer (will be printed on invoice)'))),
      'vs' => (new Varchar($this, $this->translate('Variable symbol')))->setDefaultVisible(),
      'cs' => (new Varchar($this, $this->translate('Constant symbol'))),
      'ss' => (new Varchar($this, $this->translate('Specific symbol'))),
      'date_issue' => (new Date($this, $this->translate('Issued')))->setDefaultVisible()->setDefaultValue(date('Y-m-d H:i:s')),
      'date_delivery' => (new Date($this, $this->translate('Delivered'))),
      'date_due' => (new Date($this, $this->translate('Due')))->setDefaultVisible(),
      'date_payment' => (new Date($this, $this->translate('Paid')))->setDefaultVisible(),
      'date_sent' => (new Date($this, $this->translate('Sent')))->setDefaultVisible(),
      'id_currency' => (new Lookup($this, $this->translate('Currency'), CurrencyModel::class)),
      'total_excl_vat' => new Currency($this, $this->translate('Total excl. VAT'))->setDecimals(2)->setReadonly(),
      'total_incl_vat' => new Currency($this, $this->translate('Total incl. VAT'))->setDecimals(2)->setReadonly(),
      'total_payments' => new Currency($this, $this->translate('Total payments'))->setDecimals(2)->setReadonly(),
      'notes' => (new Text($this, $this->translate('Notes'))),
      'id_workflow' => (new Lookup($this, $this->translate('Workflow'), Workflow::class))->setReadonly(),
      'id_workflow_step' => (new Lookup($this, $this->translate('Workflow step'), WorkflowStep::class))->setDefaultVisible()->setReadonly(),
      'id_template' => (new Lookup($this, $this->translate('Template'), Template::class)),
      'id_document' => (new Lookup($this, $this->translate('Document'), Document::class)),
      'pdf' => (new File($this, $this->translate('PDF'))),
      'is_readonly' => (new Boolean($this, $this->translate('Read-only')))->setReadonly()
        ->setHint($this->translate('Set when the invoice is posted to the ledger. A read-only invoice and its items cannot be changed.')),
      'virt_items' => (new Virtual($this, $this->translate('Items')))->setDefaultVisible()
        ->setProperty('sql', "
          SELECT
            CONCAT('[', GROUP_CONCAT(
              JSON_OBJECT(
                'item', item,
                'unit_price', unit_price,
                'amount', amount
              )
            ), ']')
          FROM `invoice_items` `ii`
          WHERE `ii`.`id_invoice` in (`invoices`.`id`)
        "),
      'virt_payments' => (new Virtual($this, $this->translate('Payments')))->setDefaultVisible()
        ->setProperty('sql', "
          SELECT
            CONCAT('[', GROUP_CONCAT(
              JSON_OBJECT(
                'date_payment', date_payment,
                'amount', amount
              )
            ), ']')
          FROM `invoice_payments` `ip`
          WHERE `ip`.`id_invoice` in (`invoices`.`id`)
        "),
    ]);
  }

  /**
   * [Description for describeTable]
   *
   * @return \Hubleto\Framework\Description\Table
   *
   */
  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $filters = $this->router()->urlParamAsArray("filters");

    $description = parent::describeTable();
    $description->ui['addButtonText'] = $this->translate("Add invoice");
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->show(['footer']);

    switch ($filters['fInboundOutbound'] ?? 0) {
      case self::INBOUND_INVOICE: $description->hideColumns(['id_customer']); break;
      case self::OUTBOUND_INVOICE: $description->hideColumns(['id_supplier']); break;
    }

    $description->addFilter('fInboundOutbound', [
      // 'title' => $this->translate('Inbound / Outbound'),
      'direction' => 'horizontal',
      'options' => [
        self::INBOUND_INVOICE => $this->translate('Inbound'),
        self::OUTBOUND_INVOICE => $this->translate('Outbound'),
      ]
    ]);

    $description->addFilter('fDraft', [
      // 'title' => $this->translate('Inbound / Outbound'),
      'direction' => 'horizontal',
      'options' => [
        1 => $this->translate('Draft'),
        2 => $this->translate('Issued'),
      ]
    ]);

    $description->addFilter('fType', [
      // 'title' => $this->translate('Type'),
      'options' => array_map(fn($v) => $this->translate($v), self::TYPES)
    ]);

    $description->addFilter('fDue', [
      // 'title' => $this->translate('Due / Not due'),
      'direction' => 'horizontal',
      'options' => [
        1 => $this->translate('Due'),
        2 => $this->translate('Not due'),
      ]
    ]);

    $description->addFilter('fSent', [
      // 'title' => $this->translate('Sent / Not sent'),
      'direction' => 'horizontal',
      'options' => [
        1 => $this->translate('Sent'),
        2 => $this->translate('Not sent'),
      ]
    ]);

    $description->addFilter('fPaid', [
      // 'title' => $this->translate('Paid / Not paid'),
      'direction' => 'horizontal',
      'options' => [
        1 => $this->translate('Paid'),
        2 => $this->translate('Not paid'),
      ]
    ]);

    $description->addFilter('fIssued', [
      'title' => $this->translate('Issued'),
      'options' => [
        'thisMonth' => $this->translate('This month'),
        'lastMonth' => $this->translate('Last month'),
        'beforeLastMonth' => $this->translate('Month before last'),
        'thisYear' => $this->translate('This year'),
        'lastYear' => $this->translate('Last year'),
      ],
      'default' => 0,
    ]);

    // $description->addFilter('fInvoiceWorkflowStep', Workflow::buildTableFilterForWorkflowSteps($this, 'Workflow step'));

    return $description;
  }

  /**
   * [Description for describeForm]
   *
   * @return \Hubleto\Framework\Description\Form
   *
   */
  public function describeForm(): \Hubleto\Framework\Description\Form
  {
    $description = parent::describeForm();


    /** @var Workflow */
    $mWorkflow = $this->getModel(Workflow::class);
    $description->defaultValues = $mWorkflow->applyDefaultWorkflow([], 'invoices');

    /** @var Profile */
    $mProfile = $this->getService(Profile::class);
    $defaultProfile = $mProfile->record->where('is_default', 1)->first();

    $description->defaultValues['id_profile'] = $defaultProfile['id'];
    $description->defaultValues['id_currency'] = $defaultProfile['id_currency'];

    return $description;
  }

  public function getRelationsIncludedInLoadTableData(): array|null
  {
    return ['ITEMS', 'PROFILE', 'PROFILE.COMPANY'];
  }

  public function getMaxReadLevelForLoadTableData(): int
  {
    return 2;
  }

  public function getRelationsIncludedInLoadFormData(): array|null
  {
    return ['ITEMS', 'CUSTOMER', 'SUPPLIER', 'PROFILE', 'PROFILE.COMPANY', 'CURRENCY'];
  }

  public function getMaxReadLevelForLoadFormData(): int
  {
    return 2;
  }

  /**
   * [Description for recalculateTotalsForInvoice]
   *
   * @param int $idInvoice
   *
   * @return void
   *
   */
  public function recalculateTotalsForInvoice(int $idInvoice): void
  {
    if ($idInvoice <= 0) return;

    $invoice = $this->record->find($idInvoice);
    if (!$invoice) return;

    $totalExclVat = 0;
    $totalInclVat = 0;
    $totalPayments = 0;

    // items
    $mItem = $this->getService(Item::class);
    $items = $mItem->record->where('id_invoice', $idInvoice)->get()->toArray();

    $calculator = $this->getPriceCalculatorService();

    $totals = $calculator->calculateTotals($items);

    $totalExclVat = $totals["total_excl_vat"];
    $totalInclVat = $totals["total_incl_vat"];

    // payments
    $mPayment = $this->getService(Payment::class);
    $payments = $mPayment->record->where('id_invoice', $idInvoice)->get();
    $lastPaymentTs = 0;

    foreach ($payments as $payment) {
      $totalPayments += $payment->amount;
      $lastPaymentTs = max($lastPaymentTs, strtotime($payment->date_payment));
    }

    $dataToUpdate = [
      "total_excl_vat" => $totalExclVat,
      "total_incl_vat" => $totalInclVat,
      "total_payments" => $totalPayments,
    ];

    if (
      $totalInclVat > 0
      && round($totalPayments, 2) >= round($totalInclVat, 2)
      && count($payments) > 0
    ) {
      $dataToUpdate['date_payment'] = date("Y-m-d", $lastPaymentTs);
    }

    // update
    $invoice->update($dataToUpdate);
  }

  /**
   * [Description for onBeforeCreate]
   *
   * @param array $record
   *
   * @return array
   *
   */
  public function onBeforeCreate(array $record): array
  {

    $idProfile = (int) ($record['id_profile'] ?? 0);
    $idTemplate = (int) ($record['id_template'] ?? 0);
    $idPaymentMethod = (int) ($record['id_payment_method'] ?? 0);

    /** @var Profile */
    $mProfile = $this->getService(Profile::class);

    if ($idProfile <= 0) {
      $defaultProfile = $mProfile->record->where('is_default', 1)->first();
      if (!$defaultProfile) throw new \Exception($this->translate('Default invoicing profile is not set.'));
      $idProfile = (int) $defaultProfile->id;
    }
    if ($idProfile <= 0) {
      throw new \Exception($this->translate('Invoice profile is required to create an invoice.'));
    }

    $profile = $mProfile->record->where('id', $idProfile)->first();

    $record['id_profile'] = $idProfile;

    if (isset($record['inbound_outbound']) && $record['inbound_outbound'] <= 0) $record['inbound_outbound'] = self::INBOUND_INVOICE;
    if (isset($record['type']) && $record['type'] <= 0) $record['type'] = self::TYPE_STANDARD;
    if ($idTemplate <= 0) $record['id_template'] = (int) ($profile['id_template'] ?? 0);
    if ($idPaymentMethod <= 0) $record['id_payment_method'] = (int) ($profile['id_payment_method'] ?? 0);

    $dueDays = $profile['due_days'] ?? 14;
    if ($dueDays < 0) $dueDays = 0;

    // Calculate other default values
    $record['id_currency'] = $profile['id_currency'] ?? 0;
    // $record['vs'] = preg_replace('/[^0-9]/', '', $record['number']);
    // $record['cs'] = '0308';
    $record['date_issue'] = date('Y-m-d');
    $record['date_due'] = date('Y-m-d', strtotime('+' . $dueDays . ' days'));
    if (!isset($record['date_delivery']) || strtotime($record['date_delivery']) < 1000) {
      $record['date_delivery'] = date('Y-m-d');
    }

    return parent::onBeforeCreate($record);
  }

  /**
   * [Description for onAfterCreate]
   *
   * @param array $savedRecord
   *
   * @return array
   *
   */
  public function onAfterCreate(array $savedRecord): array
  {
    $this->recalculateTotalsForInvoice((int) $savedRecord['id']);
    return parent::onAfterCreate($savedRecord);
  }

  /**
   * [Description for onAfterUpdate]
   *
   * @param array $originalRecord
   * @param array $savedRecord
   *
   * @return array
   *
   */
  public function onAfterUpdate(array $originalRecord, array $savedRecord): array
  {
    $savedRecord = parent::onAfterUpdate($originalRecord, $savedRecord);

    $this->recalculateTotalsForInvoice((int) $savedRecord['id']);

    return $savedRecord;
  }

  /**
   * [Description for onAfterLoadRecord]
   *
   * @param array $record
   *
   * @return array
   *
   */
  public function onAfterLoadRecord(array $record): array {

    $totalExclVat = 0;
    $vat = 0;
    $totalInclVat = 0;

    foreach ($record['ITEMS'] as $key => $item) { //@phpstan-ignore-line
      $vatPercent = (float) ($item['vat'] ?? 0);
      $unitPrice = (float) ($item['unit_price'] ?? 0);
      $amount = (float) ($item['amount'] ?? 0);
      $itemPrice = $unitPrice * $amount;
      $itemVat = $itemPrice*$vatPercent/100;
      $totalExclVat += $itemPrice;
      $vat += $itemVat;
      $totalInclVat += $itemPrice + $itemVat;

      $record['ITEMS'][$key]['SUMMARY'] = [
        'totalExcludingVat' => $itemPrice,
        'vat' => $itemVat,
        'totalIncludingVat' => $itemPrice + $itemVat,
      ];
    }

    $record['SUMMARY'] = [
      'totalExcludingVat' => $totalExclVat,
      'vat' => $vat,
      'totalIncludingVat' => $totalInclVat,
    ];

    return $record;

  }

  /**
   * Generates invoice and return ID of generated invoice
   *
   * @param InvoiceInterface $invoice
   *
   * @return int ID of generated invoice
   *
   */
  public function generateInvoice(Dto\Invoice $invoice): int
  {
    $idInvoice = $this->record->recordCreate([
      'id_profile' => $invoice->idProfile,
      'id_issued_by' => $invoice->idIssuedBy,
      'id_customer' => $invoice->idCustomer,
      'number' => $invoice->number,
      'vs' => $invoice->vs,
      'cs' => $invoice->cs,
      'ss' => $invoice->ss,
      'date_issue' => $invoice->date_issue,
      'date_delivery' => $invoice->date_delivery,
      'date_due' => $invoice->date_due,
      'date_payment' => $invoice->date_payment,
      'notes' => $invoice->notes,
    ])['id'];

    return $idInvoice;
  }

  /**
   * [Description for getDocumentPreviewVars]
   *
   * @param int $idInvoice
   *
   * @return array
   *
   */
  public function getDocumentPreviewVars(int $idInvoice, $relations = []): array
  {
    $vars = parent::getDocumentPreviewVars($idInvoice, ['PROFILE.COMPANY']);

    // render PayBySquare QR code
    try {
      $totalInclVat = (float) ($vars['total_incl_vat'] ?? 0);

      $totalAdvancePayments = 0;
      if (is_array($vars['PAYMENTS'])) {
        foreach ($vars['PAYMENTS'] as $payment) {
          if ((bool) $payment['is_advance_payment']) {
            $totalAdvancePayments += (float) $payment['amount'];
          }
        }
      }

      /** @disregard */
      $pbsEnc = new \Hubleto\Utilities\PayBySquareEncoder();

      $pbsEnc->setAmount(round($totalInclVat - $totalAdvancePayments, 2));
      $pbsEnc->setIBAN($vars['PROFILE']['iban'] ?? '');
      $pbsEnc->setBIC($vars['PROFILE']['swift'] ?? '');
      $pbsEnc->setBeneficiaryName($vars['PROFILE']['name'] ?? '');
      $pbsEnc->setVariableSymbol($vars['vs'] ?? '');
      $pbsEnc->setConstantSymbol($vars['cs'] ?? '');
      $pbsEnc->setSpecificSymbol($vars['ss'] ?? '');
      $pbsEnc->setNote("Invoice " . ($vars['number'] ?? ''));

      $pbsEnc->setXzPath($this->config()->getAsString('xzPath', '/usr/bin/xz'));
      $encoded = $pbsEnc->getEncodedString();

      $builder = new Builder(
        writer: new PngWriter(),
        writerOptions: [],
        validateResult: false,
        data: $encoded,
        encoding: new Encoding('UTF-8'),
        errorCorrectionLevel: ErrorCorrectionLevel::High,
        size: 120,
        margin: 1,
        roundBlockSizeMode: RoundBlockSizeMode::Margin,
        // logoPath: __DIR__.'/assets/bender.png',
        // logoResizeToWidth: 50,
        // logoPunchoutBackground: true,
        // labelText: 'Pay By Square',
        // labelFont: new OpenSans(20),
        // labelAlignment: LabelAlignment::Left
      );

      $vars['PAY_BY_SQUARE_QR_CODE'] = $builder->build(
        null, // ?WriterInterface $writer = null,
        null, // ?array $writerOptions = null,
        null, // ?bool $validateResult = null,
        null, // ?string $data = null,
        null, // ?EncodingInterface $encoding = null,
        null, // ?ErrorCorrectionLevel $errorCorrectionLevel = null,
        500, // ?int $size = null,
        2, // ?int $margin = null,
        null, // ?RoundBlockSizeMode $roundBlockSizeMode = null,
        null, // ?ColorInterface $foregroundColor = null,
        null, // ?ColorInterface $backgroundColor = null,
        null, // ?string $labelText = null,
        null, // ?FontInterface $labelFont = null,
        null, // ?LabelAlignment $labelAlignment = null,
        null, // ?MarginInterface $labelMargin = null,
        null, // ?ColorInterface $labelTextColor = null,
        null, // ?string $logoPath = null,
        null, // ?int $logoResizeToWidth = null,
        null, // ?int $logoResizeToHeight = null,
        null, // ?bool $logoPunchoutBackground = null,
      )->getDataUri();
    } catch (\Throwable $e) {
      // cannot generate QR code, doing nothing
      $vars['PAY_BY_SQUARE_QR_CODE_ERROR'] = $e->getMessage();
    }

    // return
    return $vars;

  }

  /**
   * [Description for getPriceCalculatorService]
   *
   * @return PriceCalculatorInterface
   * 
   */
  public function getPriceCalculatorService(): PriceCalculatorInterface
  {
    $priceCalculatorService = $this->config()->forApp(InvoicesApp::class)->getAsString('priceCalculatorService');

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