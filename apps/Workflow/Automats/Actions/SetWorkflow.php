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
    if ($tag == '') throw new \Exception('no step tag is set.');

    $model = $helper->updatedModel($arguments);
    if (!$model) throw new \Exception('unknown model of the saved record: "' . $helper->updatedModelClass($arguments) . '".');

    $record = $model->record->where($model->table . '.id', $helper->updatedRecordId($arguments))->first();
    $idWorkflow = (int) ($record->id_workflow ?? 0);
    if ($idWorkflow <= 0) throw new \Exception('the saved record does not use any workflow.');

    /** @var WorkflowStep */
    $mWorkflowStep = $this->getModel(WorkflowStep::class);

    $step = $mWorkflowStep->record
      ->where('id_workflow', $idWorkflow)
      ->where('tag', $tag)
      ->first()
    ;

    if (!$step) throw new \Exception('the workflow of the saved record has no step with tag "' . $tag . '".');

    $helper->updateRecord($arguments, [ 'id_workflow_step' => $step->id ]);
  }

}
