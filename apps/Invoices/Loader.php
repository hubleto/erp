<?php

namespace Hubleto\App\Community\Invoices;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   *
   */
  public function init(): void
  {
    parent::init();

    // routes
    $this->getService(Routes::class)->init($this);

    $this->addSearchSwitch('i', 'invoices');
  }

  /**
   * [Description for upgradeSchema]
   *
   * @param int $round
   *
   * @return void
   *
   */
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\Payment::class)->upgradeSchema();
      $this->getModel(Models\PaymentMethod::class)->upgradeSchema();
      $this->getModel(Models\Invoice::class)->upgradeSchema();
      $this->getModel(Models\Profile::class)->upgradeSchema();
      $this->getModel(Models\Item::class)->upgradeSchema();
      $this->installDefaultWorkflow();
    }
  }

  /**
   * Creates the default workflow of invoices (group 'invoices') if there is none. The tag 'invoice-issued'
   * marks invoices which are issued, e.g. ready to be posted to the ledger.
   *
   * @return void
   */
  public function installDefaultWorkflow(): void
  {
    if (!$this->appManager()->isAppInstalled('Hubleto\App\Community\Workflow')) return;

    /** @var \Hubleto\App\Community\Workflow\Models\Workflow $mWorkflow */
    $mWorkflow = $this->getModel(\Hubleto\App\Community\Workflow\Models\Workflow::class);
    $mWorkflow->installDefaultWorkflow('invoices', $this->translate('Invoices'), [
      ['name' => $this->translate('Draft'), 'tag' => 'invoice-draft', 'color' => '#838383'],
      ['name' => $this->translate('Issued'), 'tag' => 'invoice-issued', 'color' => '#3068a5'],
      ['name' => $this->translate('Paid'), 'tag' => 'invoice-paid', 'color' => '#008000'],
    ]);
  }

  public function generateDemoData(): void
  {
    /** @var Models\PaymentMethod */
    $mPaymentMethod = $this->getModel(Models\PaymentMethod::class);

    /** @var Models\Profile */
    $mProfile = $this->getModel(Models\Profile::class);

    $idPaymentMethod = $mPaymentMethod->record->recordCreate(['name' => $this->translate('bank transfer')])['id'];

    $mProfile->record->recordCreate([
      'name' => $this->translate('Test Profile 1'),
      'numbering_pattern' => 'T/YYYYNNNN',
      'is_default' => true,
      'id_payment_method' => $idPaymentMethod,
      'invoice_type_prefixes' => json_encode([
          Models\Invoice::TYPES[Models\Invoice::TYPE_PROFORMA] => 'PRO',
          Models\Invoice::TYPES[Models\Invoice::TYPE_ADVANCE] => 'ADV',
          Models\Invoice::TYPES[Models\Invoice::TYPE_STANDARD] => 'INV',
          Models\Invoice::TYPES[Models\Invoice::TYPE_CREDIT_NOTE] => 'CRD',
          Models\Invoice::TYPES[Models\Invoice::TYPE_DEBIT_NOTE] => 'DBT',
    ]),
      'mail_send_invoice_subject' => $this->translate('Invoice nr. {{ number }}'),
      'mail_send_invoice_body' => $this->translate('Dear customer, see attached invoice nr. {{ number }}.'),
      'mail_send_due_warning_subject' => $this->translate('Notification on due invoice nr. {{ number }}'),
      'mail_send_due_warning_body' => $this->translate('Dear customer, this is a kindly reminder on due invoice nr. {{ number }}.'),
    ]);
  }

  /**
   * Implements fulltext search functionality for tasks
   *
   * @param array $expressions List of expressions to be searched and glued with logical 'or'.
   *
   * @return array
   *
   */
  public function search(array $expressions): array
  {
    $mInvoice = $this->getModel(Models\Invoice::class);
    $qInvoices = $mInvoice->record->prepareReadQuery();

    foreach ($expressions as $e) {
      $qInvoices = $qInvoices->having(function($q) use ($e) {
        $e = (string) $e;
        $eAsInt = preg_replace('/[^0-9]/', '', $e);
        $q->orHaving('invoices.number', 'like', '%' . $e . '%');
        if (strlen($eAsInt) > 3) {
          $q->orHaving('invoices.vs', 'like', '%' . $eAsInt . '%');
        }
      });
    }

    $invoices = $qInvoices->get()->toArray();
    $results = [];

    foreach ($invoices as $invoice) {
      $results[] = [
        "id" => $invoice['id'],
        "label" => $invoice['number'] . ' ' . $invoice['vs'],
        "url" => 'invoices/' . $invoice['id'],
        "description" => $this->translate(Models\Invoice::TYPES[$invoice['type']]),
      ];
    }

    return $results;
  }
}