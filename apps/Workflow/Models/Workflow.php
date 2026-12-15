<?php

namespace Hubleto\App\Community\Workflow\Models;

use Hubleto\App\Community\Workflow\Services\Integrations;
use Hubleto\Framework\Db\Column\Boolean;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Db\Column\Integer;

class Workflow extends \Hubleto\Erp\Model
{
  public string $table = 'workflows';
  public bool $readonlyWhileUserActingIsActive = true;
  public string $recordManagerClass = RecordManagers\Workflow::class;
  public ?string $lookupSqlValue = '{%TABLE%}.name';

  public array $relations = [
    'STEPS' => [ self::HAS_MANY, WorkflowStep::class, 'id_workflow', 'id' ]
  ];

  public function describeColumns(): array
  {
    /** @var Integrations */
    $integrations = $this->getService(Integrations::class);

    return array_merge(parent::describeColumns(), [
      'name' => (new Varchar($this, $this->translate('Name')))->setRequired()->setDefaultVisible(),
      'order' => (new Integer($this, $this->translate('Order')))->setRequired()->setDefaultVisible(),
      'description' => (new Varchar($this, $this->translate('Description')))->setDefaultVisible(),
      'show_in_kanban' => (new Boolean($this, $this->translate('Show in kanban')))->setDefaultVisible(),
      'group' => (new Varchar($this, $this->translate('Group')))->setRequired()->setDefaultVisible()->setPredefinedValues($integrations->getWorkflowGroups())->addIndex('INDEX `group` (`group`)'),
    ]);
  }

  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $description = parent::describeTable();

    // $description->ui['title'] = 'Workflows';
    $description->ui['addButtonText'] = $this->translate('Add Workflow');
    $description->ui['showHeader'] = true;
    $description->ui['showFulltextSearch'] = true;
    $description->ui['showFooter'] = false;

    return $description;
  }

  /**
   * Creates the default workflow of a group if the group has no workflow yet. Used by apps when they are installed.
   *
   * @param string $group Workflow group, e.g. 'invoices'.
   * @param string $name Name of the workflow.
   * @param array $steps List of steps: [ 'name' => ..., 'tag' => ..., 'color' => ... ], in their order.
   * @param bool $showInKanban
   *
   * @return int Id of the existing or created workflow.
   */
  public function installDefaultWorkflow(string $group, string $name, array $steps, bool $showInKanban = false): int
  {
    $idWorkflow = (int) $this->record->where('group', $group)->value('id');
    if ($idWorkflow > 0) return $idWorkflow;

    $idWorkflow = (int) $this->record->recordCreate([
      'name' => $name,
      'show_in_kanban' => $showInKanban,
      'order' => (int) $this->record->max('order') + 1,
      'group' => $group,
    ])['id'];

    /** @var WorkflowStep $mWorkflowStep */
    $mWorkflowStep = $this->getModel(WorkflowStep::class);

    $order = 1;
    foreach ($steps as $step) {
      $mWorkflowStep->record->recordCreate([
        'id_workflow' => $idWorkflow,
        'name' => (string) ($step['name'] ?? ''),
        'order' => $order++,
        'color' => (string) ($step['color'] ?? '#344556'),
        'tag' => (string) ($step['tag'] ?? ''),
      ]);
    }

    return $idWorkflow;
  }

  public function getDefaultWorkflowInGroup(string $group): array
  {
    $defaultWorkflow = $this->record->where('group', $group)->with('STEPS')->first()?->toArray();

    $idWorkflow = 0;
    $idWorkflowStep = 0;
    if (is_array($defaultWorkflow)) {
      $idWorkflow = $defaultWorkflow['id'] ?? 0;
      if (is_array($defaultWorkflow['STEPS'])) {
        $idWorkflowStep = reset($defaultWorkflow['STEPS'])['id'] ?? 0;
      }
    }

    return [$defaultWorkflow, $idWorkflow, $idWorkflowStep];
  }

  public function applyDefaultWorkflow(array $record, string $group): array
  {
    list($defaultWorkflow, $idWorkflow, $idWorkflowStep) = $this->getDefaultWorkflowInGroup($group);
    if (
      ($record['id_workflow'] ?? 0) == 0
      && ($record['id_workflow_step'] ?? 0) == 0
      && $idWorkflow > 0 && $idWorkflowStep > 0
    ) {
      $record['id_workflow'] = $idWorkflow;
      $record['id_workflow_step'] = $idWorkflowStep;
    }
    return $record;
  }

  public static function buildTableFilterForWorkflowSteps(\Hubleto\Erp\Model $model, string $title): array
  {
    $fWorkflowSteps = [
      'title' => $title,
      'type' => 'multipleSelectButtons',
      'options' => [],
      'colors' => [],
    ];
    $workflowStepsUsed = $model->record->with('WORKFLOW_STEP')->groupBy('id_workflow_step')->get();
    if ($workflowStepsUsed) {
      foreach ($workflowStepsUsed as $step) {
        if ($step->WORKFLOW_STEP) {
          $fWorkflowSteps['options'][$step->WORKFLOW_STEP->id] = $step->WORKFLOW_STEP->name;
          $fWorkflowSteps['colors'][$step->WORKFLOW_STEP->id] = $step->WORKFLOW_STEP->color;
        }
      }
    }
    return $fWorkflowSteps;
  }

}
