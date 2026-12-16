<?php

namespace Hubleto\App\Community\Workflow\Controllers\Api;

use Exception;
use Hubleto\Framework\Helper;
use Hubleto\App\Community\Workflow\Models\Workflow;
use Hubleto\App\Community\Workflow\Models\WorkflowHistory;

class GetWorkflows extends \Hubleto\Erp\Controllers\ApiController
{

  public array $parameters = [
    'model' => ['type' => 'string', 'description' => 'Class of the model, e.g. Hubleto\\App\\Community\\Deals\\Models\\Deal. Backslashes may be replaced by slashes.'],
    'recordId' => ['type' => 'integer', 'description' => 'ID of the record.'],
  ];

  public bool $permittedForAllUsers = true;

  public function renderJson(): array
  {
    $model = $this->router()->urlParamAsString('model');
    $recordId = $this->router()->urlParamAsString('recordId');

    $model = trim(str_replace('/', '\\', $model), '\\');

    /** @var Workflow */
    $mWorkflow = $this->getModel(Workflow::class);

    /** @var WorkflowHistory */
    $mWorkflowHistory = $this->getModel(WorkflowHistory::class);

    $workflows = Helper::keyBy('id', $mWorkflow->record->prepareReadQuery()->get()?->toArray());

    $history = [];
    if (!empty($model) && $recordId > 0) {
      $history = $mWorkflowHistory->record
        ->with(['USER' => function ($query) {
          $query->select('id', 'nick');
        }])
        ->with('WORKFLOW_STEP')
        ->where('model', $model)
        ->where('record_id', $recordId)
        ->orderBy('datetime_change', 'desc')
        ->get()?->toArray()
      ;
    }

    return [
      "status" => "success",
      "workflows" => $workflows,
      "history" => $history,
    ];
  }

}
