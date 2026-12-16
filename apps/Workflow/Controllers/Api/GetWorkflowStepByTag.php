<?php

namespace Hubleto\App\Community\Workflow\Controllers\Api;

use Exception;
use Hubleto\App\Community\Workflow\Models\WorkflowStep;

class GetWorkflowStepByTag extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idWorkflow' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the workflow.'],
    'tag' => ['type' => 'string', 'required' => true, 'description' => 'Tag of the step.'],
  ];

  public function renderJson(): array
  {

    $idWorkflow = $this->router()->urlParamAsInteger('idWorkflow');
    $tag = $this->router()->urlParamAsString('tag');

    $mWorkflowStep = $this->getService(WorkflowStep::class);

    $step = $mWorkflowStep->record->where('id_workflow', $idWorkflow)->where('tag', $tag)->first()?->toArray();

    return (is_array($step) ? $step : []);
  }

}
