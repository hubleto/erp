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
    $this->getService(Initializers\Routes::class)->init($this);

    $this->addSearchSwitch('i', 'invoices');

    // workflows (Workflow app)
    $this->getService(Initializers\Workflows::class)->init($this);

    // app menu (Desktop app)
    $this->getService(Initializers\Desktop::class)->init($this);

    // pricing by price lists (PriceLists app)
    $this->getService(Initializers\PriceLists::class)->init($this);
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
    }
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
   * [Description for getSidebarBadgeNumber]
   *
   * @return int
   *
   */
  public function getSidebarBadgeNumber(): int
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    $preparedItemsCount = $counter->preparedItems();
    // $notPaidInvoicesCount = $counter->notPaidInvoices();
    $dueAndNotPaidInvoicesCount = $counter->dueAndNotPaidInvoices();
    $unsentInvoicesCount = $counter->unsentInvoices();

    return
      $preparedItemsCount
      + $dueAndNotPaidInvoicesCount
      + $unsentInvoicesCount
    ;
  }

  /**
   * [Description for renderAlerts]
   *
   * @return string
   *
   */
  public function renderAlerts(): string
  {

    /** @var Counter */
    $counter = $this->getService(Counter::class);

    // $preparedItemsCount = $counter->preparedItems();
    $draftInvoicesCount = $counter->draftInvoices();
    $notPaidInvoicesCount = $counter->notPaidInvoices();
    $dueAndNotPaidInvoicesCount = $counter->dueAndNotPaidInvoices();
    $unsentInvoicesCount = $counter->unsentInvoices();

    return 
      ($draftInvoicesCount > 0 ? '
        <a href="' . $this->env()->projectUrl . '/invoices?filters%5BfInboundOutbound%5D=2&filters%5BfDraft%5D=1">'
          . $this->translate('Drafts') . ': ' . $draftInvoicesCount
        . '</a><br/>
      ' : '')
      . ($notPaidInvoicesCount > 0 ? '
        <a href="' . $this->env()->projectUrl . '/invoices?filters%5BfInboundOutbound%5D=2&filters%5BfIssued%5D=0&filters%5BfPaid%5D=2">'
          . $this->translate('Not paid') . ': ' . $notPaidInvoicesCount
        . '</a><br/>
      ' : '')
      . ($dueAndNotPaidInvoicesCount > 0 ? '
        <a href="' . $this->env()->projectUrl . '/invoices?filters%5BfInboundOutbound%5D=2&filters%5BfIssued%5D=0&filters%5BfDue%5D=1&filters%5BfPaid%5D=2">'
          . $this->translate('Due and not paid') . ': ' . $dueAndNotPaidInvoicesCount
        . '</a><br/>
      ' : '')
      . ($unsentInvoicesCount > 0 ? '
        <a href="' . $this->env()->projectUrl . '/invoices?filters%5BfInboundOutbound%5D=2&filters%5BfIssued%5D=0&filters%5BfSent%5D=2">'
          . $this->translate('Not sent') . ': ' . $unsentInvoicesCount
        . '</a><br/>
      ' : '')
    ;
  }

  /**
   * [Description for renderSecondSidebar]
   *
   * @return string
   *
   */
  public function renderSecondSidebar(): string
  {

  /** @var Counter */
    $counter = $this->getService(Counter::class);

    $preparedItemsCount = $counter->preparedItems();
    $draftInvoicesCount = $counter->draftInvoices();

    return '
      ' . $this->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->secondSidebarButton('invoices?filters%5BfDraft%5D=1', 'fas fa-pen-to-square', 'Drafts', $draftInvoicesCount) . '
        ' . $this->secondSidebarButton('invoices/items', 'fas fa-list', 'Items', $preparedItemsCount) . '
        ' . $this->secondSidebarButton('invoices/payments', 'fas fa-euro-sign', 'Payments') . '
        ' . $this->secondSidebarButton('invoices/payment-methods', 'fas fa-wallet', 'Payment methods') . '
        ' . $this->secondSidebarButton('invoices/profiles', 'fas fa-address-card', 'Invoicing profiles') . '
      </div>
    ';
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