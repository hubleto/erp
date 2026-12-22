<?php

namespace Hubleto\App\Community\Invoices\Models;

use Hubleto\Framework\Db\Column\Date;
use Hubleto\Framework\Db\Column\Decimal;
use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Boolean;

class Payment extends \Hubleto\Erp\Model
{
  public string $table = 'invoice_payments';
  public string $recordManagerClass = RecordManagers\Payment::class;
  public ?string $lookupSqlValue = '{%TABLE%}.date_payment';
  public ?string $lookupUrlDetail = 'invoices/payments/{%ID%}';
  public ?string $lookupUrlAdd = 'invoices/payments/add';

  public array $relations = [
    'INVOICE' => [ self::BELONGS_TO, Invoice::class, "id_invoice" ],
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
      'id_invoice' => (new Lookup($this, $this->translate('Invoice'), Invoice::class)),
      'date_payment' => (new Date($this, $this->translate('Payment date')))->setDefaultVisible()->setDefaultValue(date('Y-m-d')),
      'amount' => (new Decimal($this, $this->translate('Amount')))->setDefaultVisible(),
      'is_advance_payment' => (new Boolean($this, $this->translate('Is advance payment')))->setDefaultVisible(),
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
    $description = parent::describeTable();
    $description->ui['addButtonText'] = $this->translate("Add payment");
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);

    return $description;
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
    $savedRecord = parent::onAfterCreate($savedRecord);

    $idInvoice = (int) $savedRecord['id_invoice'];

    if ($idInvoice > 0) {
      /** @var Invoice */
      $mInvoice = $this->getModel(Invoice::class);
      $mInvoice->recalculateTotalsForInvoice($idInvoice);
    }

    return $savedRecord;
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

    $idInvoice = (int) $savedRecord['id_invoice'];

    if ($idInvoice > 0) {
      /** @var Invoice */
      $mInvoice = $this->getModel(Invoice::class);
      $mInvoice->recalculateTotalsForInvoice($idInvoice);
    }

    return $savedRecord;
  }

  /**
   * Id of the invoice of the record being deleted. Read in onBeforeDelete(),
   * because the record no longer exists in onAfterDelete().
   */
  protected int $idInvoiceOfDeletedRecord = 0;

  /**
   * [Description for onBeforeDelete]
   *
   * @param int $id
   *
   * @return int
   *
   */
  public function onBeforeDelete(int $id): int
  {
    $this->idInvoiceOfDeletedRecord = (int) ($this->record->where('id', $id)->value('id_invoice') ?? 0);
    return parent::onBeforeDelete($id);
  }

  /**
   * Recalculates totals of the invoice after its payment was deleted.
   *
   * @param int $id
   *
   * @return int
   *
   */
  public function onAfterDelete(int $id): int
  {
    $id = parent::onAfterDelete($id);

    if ($this->idInvoiceOfDeletedRecord > 0) {
      /** @var Invoice */
      $mInvoice = $this->getModel(Invoice::class);
      $mInvoice->recalculateTotalsForInvoice($this->idInvoiceOfDeletedRecord);
      $this->idInvoiceOfDeletedRecord = 0;
    }

    return $id;
  }

}
