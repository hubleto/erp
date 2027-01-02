<?php

namespace Hubleto\App\Community\Leads\Controllers\Api;

use Exception;
use Hubleto\App\Community\Leads\Models\Lead;
use Hubleto\App\Community\Workflow\Models\WorkflowStep;

/**
 * Moves several leads to other workflow steps. The status of a lead is its workflow step.
 */
class SaveBulkStatusChange extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'record' => ['type' => 'array', 'required' => true, 'description' => 'Leads to change, each as {"id": ID of the lead, "id_workflow_step": ID of the new workflow step}.', 'items' => ['type' => 'object']],
  ];

  public function renderJson(): array
  {

    $records = $this->router()->urlParamAsArray("record");

    /** @var Lead */
    $mLead = $this->getModel(Lead::class);

    /** @var WorkflowStep */
    $mWorkflowStep = $this->getModel(WorkflowStep::class);

    try {
      // everything is checked before the first lead is changed
      $changes = [];
      foreach ($records as $lead) {
        $idLead = (int) ($lead["id"] ?? 0);
        $idWorkflowStep = (int) ($lead["id_workflow_step"] ?? 0);

        $step = $mWorkflowStep->record
          ->where("id", $idWorkflowStep)
          ->whereHas("WORKFLOW", fn($q) => $q->where("group", "leads"))
          ->first()
        ;
        if (!$step) throw new Exception($this->translate("Workflow step of the lead was not found."));
        if (!$mLead->record->find($idLead)) throw new Exception($this->translate("Lead was not found."));

        $changes[] = [
          "id" => $idLead,
          "id_workflow" => (int) $step->id_workflow,
          "id_workflow_step" => $idWorkflowStep,
        ];
      }

      foreach ($changes as $change) {
        // the whole lead is passed, because columns missing in the record would be logged in the history as changed to "None"
        $originalLead = $mLead->record->find($change["id"])->toArray();
        $mLead->record->recordUpdate(array_merge($originalLead, $change), $originalLead);
      }
    } catch (Exception $e) {
      return [
        "status" => "failed",
        "error" => $e->getMessage()
      ];
    }

    return [
      "status" => "success",
    ];
  }

}
