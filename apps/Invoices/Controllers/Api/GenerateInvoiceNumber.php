<?php declare(strict_types=1);

namespace Hubleto\App\Community\Invoices\Controllers\Api;

use Hubleto\App\Community\Invoices\Models\Invoice;
use Hubleto\App\Community\Invoices\Models\Profile;

class GenerateInvoiceNumber extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idInvoice' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the invoice.'],
  ];

  public function renderJson(): array
  {

    $idInvoice = $this->router()->urlParamAsInteger('idInvoice', 0);

    /** @var Invoice */
    $mInvoice = $this->getService(Invoice::class);
    $invoice = $mInvoice->record->where('id', $idInvoice)->first();
    if (!$invoice) throw new \Exception($this->translate('Invoice not found.'));
    $idProfile = $invoice['id_profile'] ?? 0;

    /** @var Profile */
    $mProfile = $this->getService(Profile::class);
    $profile = $mProfile->record->where('id', $idProfile)->first();
    if (!$profile) throw new \Exception($this->translate('Invoice profile not found.'));

    $numberingPattern = (string) ($profile->numbering_pattern ?? 'YYYY/NNNN');

    $invoicesThisYear = $mInvoice->record
      ->whereYear('date_delivery', date('Y'))
      ->where('id', '!=', $idInvoice)
      ->where('id_profile', $idProfile)
      ->where('inbound_outbound', $invoice->inbound_outbound)
      ->where('type', $invoice->type)
      ->get()
    ;

    $dueDays = $profile['due_days'] ?? 14;
    if ($dueDays < 0) $dueDays = 0;

    // Extract start and end offset of the invoice number from the
    // numbering pattern of the invoicing profile
    $nPositionStart = -1;
    $nPositionEnd = -1;
    for ($n = 0; $n < strlen($numberingPattern); $n++) {
      $c = $numberingPattern[$n];
      if ($c == 'N' && $nPositionStart == -1) {
        $nPositionStart = $n;
      } else if ($c != 'N' && $nPositionStart >= 0) {
        $nPositionEnd = $n;
      }
    }
    if ($nPositionEnd == -1) $nPositionEnd = $n;

    // Extract highest number of the invoice
    $maxNumber = 0;
    foreach ($invoicesThisYear as $i) {
      $maxNumber = max($maxNumber, (int) substr($i->number ?? '', $nPositionStart, $nPositionEnd));
    }

    $invoiceTypePrefixes = @json_decode($profile['invoice_type_prefixes'], true);
    $recordTypeAsString = Invoice::TYPES[$invoice->type] ?? '';

    // Calculate number of the new invoice
    $number = $numberingPattern;
    $number = str_replace('T', $invoiceTypePrefixes[$recordTypeAsString] ?? '', $number);
    $number = str_replace('YYYY', date('Y'), $number);
    $number = str_replace('YY', date('y'), $number);
    $number = str_replace('MM', date('m'), $number);
    $number = str_replace('DD', date('d'), $number);
    $number = str_replace('NNNNNN', str_pad((string) ($maxNumber + 1), 6, '0', STR_PAD_LEFT), $number);
    $number = str_replace('NNNNN', str_pad((string) ($maxNumber + 1), 5, '0', STR_PAD_LEFT), $number);
    $number = str_replace('NNNN', str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT), $number);
    $number = str_replace('NNN', str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT), $number);
    $number = str_replace('NN', str_pad((string) ($maxNumber + 1), 2, '0', STR_PAD_LEFT), $number);

    $variableSymbol = preg_replace('/[^0-9]/', '', $number);

    $mInvoice->record
      ->where('id', $idInvoice)
      ->update(['number' => $number, 'vs' => $variableSymbol]);

    $this->moveToIssuedWorkflowStep((int) $invoice->id_workflow, (int) $invoice->id_workflow_step, $idInvoice);

    return [
      'status' => 'success',
      'idInvoice' => $idInvoice,
      'number' => $number,
      'variableSymbol' => $variableSymbol,
    ];
  }

  /**
   * Moves an issued invoice from its draft step (tag 'invoice-draft' or no step) to the step tagged
   * 'invoice-issued' of its workflow, if the workflow has such step.
   *
   * @param int $idWorkflow
   * @param int $idWorkflowStep
   * @param int $idInvoice
   *
   * @return void
   */
  protected function moveToIssuedWorkflowStep(int $idWorkflow, int $idWorkflowStep, int $idInvoice): void
  {
    if ($idWorkflow <= 0 || !$this->appManager()->isAppInstalled('Hubleto\App\Community\Workflow')) return;

    /** @var \Hubleto\App\Community\Workflow\Models\WorkflowStep $mWorkflowStep */
    $mWorkflowStep = $this->getModel(\Hubleto\App\Community\Workflow\Models\WorkflowStep::class);

    $currentTag = $idWorkflowStep > 0 ? (string) $mWorkflowStep->record->where('id', $idWorkflowStep)->value('tag') : '';
    if ($currentTag != '' && $currentTag != 'invoice-draft') return;

    $idIssuedStep = (int) $mWorkflowStep->record
      ->where('id_workflow', $idWorkflow)
      ->where('tag', 'invoice-issued')
      ->value('id')
    ;

    if ($idIssuedStep > 0) {
      /** @var Invoice */
      $mInvoice = $this->getModel(Invoice::class);
      $mInvoice->record->where('id', $idInvoice)->update(['id_workflow_step' => $idIssuedStep]);
    }
  }
}