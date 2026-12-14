<?php

namespace Hubleto\App\Community\Cashdesk;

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
      $this->getModel(Models\CashRegister::class)->upgradeSchema();
      $this->getModel(Models\Receipt::class)->upgradeSchema();
      $this->getModel(Models\ReceiptItem::class)->upgradeSchema();
      $this->installDefaultWorkflow();
    }
  }

  /**
   * Creates the default workflow of receipts (group 'receipts') if there is none. The tag 'receipt-closed'
   * marks closed receipts, e.g. ready to be posted to the ledger.
   *
   * @return void
   */
  public function installDefaultWorkflow(): void
  {
    if (!$this->appManager()->isAppInstalled('Hubleto\App\Community\Workflow')) return;

    /** @var \Hubleto\App\Community\Workflow\Models\Workflow $mWorkflow */
    $mWorkflow = $this->getModel(\Hubleto\App\Community\Workflow\Models\Workflow::class);
    $mWorkflow->installDefaultWorkflow('receipts', $this->translate('Receipts'), [
      ['name' => $this->translate('Open'), 'tag' => 'receipt-open', 'color' => '#838383'],
      ['name' => $this->translate('Closed'), 'tag' => 'receipt-closed', 'color' => '#008000'],
    ]);
  }

  /**
   * [Description for generateDemoData]
   *
   * @return void
   * 
   */
  public function generateDemoData(): void
  {
    $mCashRegister = $this->getModel(Models\CashRegister::class);
    $mReceipt = $this->getModel(Models\Receipt::class);
    $mReceiptItem = $this->getModel(Models\ReceiptItem::class);

    $idCashRegister = $mCashRegister->record->recordCreate([
      'id_company' => 1,
      'identifier' => rand(1000, 9999) . rand(1000, 9999),
      'description' => 'DEMO Cash Register'
    ])['id'];

    // $mProduct = $this->getModel(\Hubleto\App\Community\Products\Models\Product::class);
    // $idsProduct = $mProduct->record->pluck('id');

    // for ($i = 1; $i < 10; $i++) {
    //   $idReceipt = $mReceipt->record->recordCreate([
    //     'id_company' => 1,
    //     'id_cash_register' => $idCashRegister,
    //     'number' => date('Y') . '-' . $i,
    //     'created' => date('Y-m-d H:i:s'),
    //   ])['id'];

    //   $totalReceiptPriceExclVat = 0;
    //   $totalReceiptPriceInclVat = 0;

    //   for ($j = 1; $j < rand(3, 5); $j++) {
    //     $vatPercent = 23;
    //     $quantity = rand(1, 25);

    //     $unitPriceExclVat = rand(100, 200) / 23;
    //     $unitVat = $unitPriceExclVat * $vatPercent / 100;
    //     $unitPriceInclVat = $unitPriceExclVat + $unitVat;
    //     $totalPriceExclVat = $unitPriceExclVat * $quantity;
    //     $totalVat = $unitVat * $quantity;
    //     $totalPriceInclVat = $unitPriceExclVat * $quantity;

    //     $totalReceiptPriceExclVat += $totalPriceExclVat;
    //     $totalReceiptPriceInclVat += $totalPriceInclVat;

    //     $mReceiptItem->record->recordCreate([
    //       'id_receipt' => $idReceipt,
    //       'id_product' => $idsProduct[rand(0, count($idsProduct) - 1)],
    //       'quantity' => $quantity,
    //       'vat_percent' => $vatPercent,
    //       'unit_price_excl_vat' => $unitPriceExclVat,
    //       'unit_price_incl_vat' => $unitPriceInclVat,
    //       'unit_vat' => $unitVat,
    //       'total_price_excl_vat' => $totalPriceExclVat,
    //       'total_price_incl_vat' => $totalPriceInclVat,
    //       'total_vat' => $totalVat,
    //     ]);
    //   }

    //   $mReceipt->record->where('id', $idReceipt)->update([
    //     'total_price_excl_vat' => $totalReceiptPriceExclVat,
    //     'total_price_incl_vat' => $totalReceiptPriceInclVat,
    //   ]);
    // }
  }
}
