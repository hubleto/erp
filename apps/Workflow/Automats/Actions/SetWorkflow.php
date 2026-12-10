<?php

namespace Hubleto\App\Community\Workflow\Automats\Actions;

use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;
use Hubleto\App\Community\Automat\Services\ActionHelper;
use Hubleto\App\Community\Workflow\Models\WorkflowStep;
use Hubleto\Erp\Core;

/**
 * Moves the saved record to the step with the given tag, in the workflow the record already uses.
 *
 * Arguments:
 *   - tag: tag of the workflow step, e.g. deal-lost.
 */
class SetWorkflow extends Core implements AutomatActionInterface
{

  public function execute(array $arguments): void
  {
    /** @var ActionHelper */
    $helper = $this->getService(ActionHelper::class);

    $tag = $helper->stringArgument($arguments, 'tag');
    $model = $helper->updatedModel($arguments);
    if ($tag == '' || !$model) return;

    $record = $model->record->where($model->table . '.id', $helper->updatedRecordId($arguments))->first();
    $idWorkflow = (int) ($record->id_workflow ?? 0);
    if ($idWorkflow <= 0) return;

    /** @var WorkflowStep */
    $mWorkflowStep = $this->getModel(WorkflowStep::class);

    $step = $mWorkflowStep->record
      ->where('id_workflow', $idWorkflow)
      ->where('tag', $tag)
      ->first()
    ;

    if ($step) {
      $helper->updateRecord($arguments, [ 'id_workflow_step' => $step->id ]);
    }
  }

}
