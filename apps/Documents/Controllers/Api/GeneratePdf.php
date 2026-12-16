<?php declare(strict_types=1);

namespace Hubleto\App\Community\Documents\Controllers\Api;

use Hubleto\App\Community\Documents\Generator;

class GeneratePdf extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'model' => ['type' => 'string', 'required' => true, 'description' => 'Class of the model, e.g. Hubleto\\App\\Community\\Deals\\Models\\Deal. Backslashes may be replaced by slashes.'],
    'recordId' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the record.'],
    'documentName' => ['type' => 'string', 'description' => 'Name of the generated document.'],
  ];

  public function renderJson(): array
  {

    $model = $this->router()->urlParamAsString('model');
    $recordId = $this->router()->urlParamAsInteger('recordId');
    $documentName = $this->router()->urlParamAsString('documentName');

    /** @var Generator */
    $generator = $this->getService(Generator::class);

    list($idDocument, $pdfFile) = $generator->generatePdf($model, $recordId, $documentName);

    return [
      'idDocument' => $idDocument,
      'pdfFile' => $pdfFile,
    ];
  }
}
