<?php

namespace Hubleto\App\Community\Automat\Automats\Evaluators;

use Hubleto\App\Community\Automat\Interfaces\AutomatEvaluatorInterface;
use Hubleto\App\Community\Workflow\Models\WorkflowStep;
use Hubleto\Erp\Core;

class WorkflowCompare extends Core implements AutomatEvaluatorInterface
{

  /**
   * [Description for matches]
   *
   * @param array $condition
   * 
   * @return bool
   * 
   */
  public function matches(array $condition): bool
  {
    $updatedRecord = $condition['updatedRecord'] ?? [];
    $tagIs = $condition['tagIs'] ?? '';
    $tagIsNot = $condition['tagIsNot'] ?? '';

    /** @var WorkflowStep */
    $mWorkflowStep = $this->getModel(WorkflowStep::class);

    $step = $mWorkflowStep->record->where('id', $updatedRecord['id_workflow_step'] ?? 0);
    if (!empty($tagIs)) $step->where('tag', $tagIs);
    if (!empty($tagIsNot)) $step->whereNot('tag', $tagIsNot);
    $step = $step->first();

    return $step && $step->id > 0;
  }

}