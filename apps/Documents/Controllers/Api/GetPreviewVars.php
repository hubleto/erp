<?php declare(strict_types=1);

namespace Hubleto\App\Community\Documents\Controllers\Api;

use Hubleto\App\Community\Documents\Generator;

class GetPreviewVars extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'model' => ['type' => 'string', 'required' => true, 'description' => 'Class of the model, e.g. Hubleto\\App\\Community\\Deals\\Models\\Deal. Backslashes may be replaced by slashes.'],
    'recordId' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the record.'],
  ];

  public function renderJson(): array
  {
    $model = $this->router()->urlParamAsString('model');
    $recordId = $this->router()->urlParamAsInteger('recordId');

    /** @var Generator */
    $generator = $this->getService(Generator::class);

    return [
      'vars' => $generator->getPreviewVars($model, $recordId)
    ];
  }
}
