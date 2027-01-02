<?php

namespace Hubleto\App\Community\Projects\Controllers\Api;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Orders\Models\Order;
use Hubleto\App\Community\Projects\Models\Expense;
use Hubleto\App\Community\Projects\Models\Milestone;
use Hubleto\App\Community\Projects\Models\MilestoneReport;
use Hubleto\App\Community\Projects\Models\MilestoneTask;
use Hubleto\App\Community\Projects\Models\Project;
use Hubleto\App\Community\Projects\Models\ProjectOrder;
use Hubleto\App\Community\Projects\Models\ProjectTask;
use Hubleto\App\Community\Projects\Services\ProjectApi;
use Hubleto\App\Community\Tasks\Models\Task;
use Hubleto\App\Community\Workflow\Models\WorkflowStep;
use Hubleto\App\Community\Worksheets\Models\Activity;

/**
 * Returns the details of a project needed to manage it: description, people, deadlines, workflow steps, milestones with
 * progress reports, tasks with to-dos and worked hours, orders, expenses, and a summary of progress, hours and budget.
 */
class GetProject extends \Hubleto\Erp\Controllers\ApiController
{
  public bool $restAccessEnabled = true;

  public array $parameters = [
    'idProject' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the project, see ListProjects.'],
    'onlyOpenTasks' => ['type' => 'boolean', 'default' => false, 'description' => 'Leaves closed tasks out of `tasks`. They are still counted in `summary`.'],
  ];

  /** Fields returned in addition to ProjectApi::PROJECT_FIELDS. */
  public const DETAIL_FIELDS = [
    'description' => ['description', 'string'],
    'notes' => ['notes', 'string'],
    'idContact' => ['id_contact', 'integer'],
    'contact' => ['_LOOKUP[id_contact]', 'string'],
    'idDeal' => ['id_deal', 'integer'],
    'deal' => ['_LOOKUP[id_deal]', 'string'],
    'onlineDocumentationFolder' => ['online_documentation_folder', 'string'],
  ];

  public const TASK_FIELDS = [
    'id' => ['id', 'integer'],
    'identifier' => ['identifier', 'string'],
    'title' => ['title', 'string'],
    'description' => ['description', 'string'],
    'idDeveloper' => ['id_developer', 'integer'],
    'developer' => ['_LOOKUP[id_developer]', 'string'],
    'idTester' => ['id_tester', 'integer'],
    'tester' => ['_LOOKUP[id_tester]', 'string'],
    'workflowStep' => ['_LOOKUP[id_workflow_step]', 'string'],
    'priority' => ['priority', 'integer'],
    'estimatedHours' => ['hours_estimation', 'number'],
    'workedHours' => ['virt_worked_hours', 'number'],
    'estimatedDays' => ['duration_days', 'integer'],
    'dateStart' => ['date_start', 'string'],
    'dateDeadline' => ['date_deadline', 'string'],
    'isChargeable' => ['is_chargeable', 'boolean'],
    'isClosed' => ['is_closed', 'boolean'],
  ];

  public const TODO_FIELDS = [
    'todo' => ['todo', 'string'],
    'idResponsible' => ['id_responsible', 'integer'],
    'dateDeadline' => ['date_deadline', 'string'],
    'isClosed' => ['is_closed', 'boolean'],
  ];

  public const MILESTONE_FIELDS = [
    'id' => ['id', 'integer'],
    'title' => ['title', 'string'],
    'description' => ['description', 'string'],
    'expectedOutput' => ['expected_output', 'string'],
    'idResponsible' => ['id_responsible', 'integer'],
    'responsible' => ['_LOOKUP[id_responsible]', 'string'],
    'dateDue' => ['date_due', 'string'],
    'isClosed' => ['is_closed', 'boolean'],
  ];

  public const REPORT_FIELDS = [
    'idMilestone' => ['id_milestone', 'integer'],
    'dateReport' => ['date_report', 'string'],
    'progressPercent' => ['progress_percent', 'integer'],
    'summary' => ['summary', 'string'],
    'details' => ['details', 'string'],
    'reportedBy' => ['_LOOKUP[id_reported_by]', 'string'],
  ];

  public const ORDER_FIELDS = [
    'id' => ['id', 'integer'],
    'identifier' => ['identifier', 'string'],
    'title' => ['title', 'string'],
    'priceExclVat' => ['price_excl_vat', 'number'],
    'currency' => ['_LOOKUP[id_currency]', 'string'],
    'dateOrder' => ['date_order', 'string'],
    'requiredDeliveryDate' => ['required_delivery_date', 'string'],
    'isClosed' => ['is_closed', 'boolean'],
  ];

  public const EXPENSE_FIELDS = [
    'date' => ['date', 'string'],
    'reason' => ['reason', 'string'],
    'amount' => ['amount', 'number'],
    'spentBy' => ['_LOOKUP[id_spent_by]', 'string'],
    'approvedBy' => ['_LOOKUP[id_approved_by]', 'string'],
  ];

  /**
   * @throws \Exception If the project does not exist or the user may not read it.
   *
   * @return array
   */
  public function response(): array
  {
    /** @var ProjectApi */
    $projectApi = $this->getService(ProjectApi::class);

    /** @var Project */
    $mProject = $this->getModel(Project::class);

    $idProject = $this->router()->urlParamAsInteger('idProject');
    $record = $idProject <= 0 ? null : $mProject->record->prepareReadQuery(null, 0, [])
      ->where($mProject->table . '.id', $idProject)
      ->first()
      ?->toArray()
    ;

    if (!$record || !$mProject->getPermissions($record)[1]) {
      throw new \Exception('Project was not found.');
    }

    $today = date('Y-m-d');
    $project = $projectApi->formatRecord($record, ProjectApi::PROJECT_FIELDS + self::DETAIL_FIELDS);
    $project['isOverdue'] = $projectApi->isOverdue($project['isClosed'], $project['dateDeadline'], $today);

    $project['sharedWith'] = $this->getSharedWith((string) ($record['shared_with'] ?? ''));

    $tasks = $this->loadTasks($projectApi, $idProject, $today);
    $milestones = $this->loadMilestones($projectApi, $idProject, $today);

    /** @var Expense */
    $mExpense = $this->getModel(Expense::class);
    $expenses = $projectApi->loadRecords(
      $mExpense,
      $mExpense->record->prepareReadQuery(null, 0, [])->where($mExpense->table . '.id_project', $idProject)->orderBy($mExpense->table . '.date'),
      self::EXPENSE_FIELDS
    );

    $workedByUser = $this->loadWorkedByUser(array_column($tasks, 'id'));
    $summary = $this->getSummary($project, $tasks, $milestones, $expenses, $workedByUser);

    if ($this->router()->urlParamAsBool('onlyOpenTasks')) {
      $tasks = array_values(array_filter($tasks, fn($task) => !$task['isClosed']));
    }

    return [
      'status' => 'success',
      'project' => $project,
      'summary' => $summary,
      'workflowSteps' => $this->loadWorkflowSteps((int) ($record['id_workflow'] ?? 0)),
      'milestones' => $milestones,
      'tasks' => $tasks,
      'workedByUser' => $workedByUser,
      'orders' => $this->loadOrders($projectApi, $idProject),
      'expenses' => $expenses,
    ];
  }

  /**
   * @param string $json Column shared_with: a JSON object, ID of the user => 'read' or 'modify'.
   *
   * @return array<int, array{idUser: int, access: string}> Users with whom the project is shared.
   */
  public function getSharedWith(string $json): array
  {
    $sharedWith = json_decode($json, true);
    $result = [];
    foreach (is_array($sharedWith) ? $sharedWith : [] as $idUser => $access) {
      if (is_string($access) && $access !== '') $result[] = ['idUser' => (int) $idUser, 'access' => $access];
    }
    return $result;
  }

  /**
   * Returns the numbers a project manager follows. Labor costs are all worked hours multiplied by the average hourly costs
   * of the project. Without a budget, the remaining budget is NULL.
   *
   * @param array $project
   * @param array $tasks All tasks of the project, also closed.
   * @param array $milestones
   * @param array $expenses
   * @param array $workedByUser
   *
   * @return array<string, int|float|null>
   */
  public function getSummary(array $project, array $tasks, array $milestones, array $expenses, array $workedByUser): array
  {
    $count = fn(array $records, string $flag): int => count(array_filter($records, fn($record) => $record[$flag]));

    $workedHours = array_sum(array_column($workedByUser, 'workedHours'));
    $laborCosts = $workedHours * (float) $project['averageHourlyCosts'];
    $expensesAmount = array_sum(array_column($expenses, 'amount'));

    return [
      'tasksCount' => count($tasks),
      'closedTasksCount' => $count($tasks, 'isClosed'),
      'overdueTasksCount' => $count($tasks, 'isOverdue'),
      'milestonesCount' => count($milestones),
      'closedMilestonesCount' => $count($milestones, 'isClosed'),
      'overdueMilestonesCount' => $count($milestones, 'isOverdue'),
      'estimatedHours' => round(array_sum(array_column($tasks, 'estimatedHours')), 2),
      'workedHours' => round($workedHours, 2),
      'chargeableHours' => round(array_sum(array_column($workedByUser, 'chargeableHours')), 2),
      'laborCosts' => round($laborCosts, 2),
      'expenses' => round($expensesAmount, 2),
      'budget' => $project['budget'],
      'remainingBudget' => (float) $project['budget'] > 0 ? round($project['budget'] - $laborCosts - $expensesAmount, 2) : null,
    ];
  }

  /**
   * @param ProjectApi $projectApi
   * @param int $idProject
   * @param string $today Date, YYYY-MM-DD.
   *
   * @return array Tasks of the project with their to-dos.
   */
  private function loadTasks(ProjectApi $projectApi, int $idProject, string $today): array
  {
    /** @var ProjectTask */
    $mProjectTask = $this->getModel(ProjectTask::class);

    /** @var Task */
    $mTask = $this->getModel(Task::class);

    $taskIds = $mProjectTask->record->where('id_project', $idProject)->pluck('id_task')->toArray();
    $query = $mTask->record->prepareReadQuery(null, 0, [])->whereIn($mTask->table . '.id', $taskIds)->orderBy($mTask->table . '.id');

    $tasks = [];
    foreach ($query->get()->toArray() as $record) {
      if (!$mTask->getPermissions($record)[1]) continue;

      $task = $projectApi->formatRecord($record, self::TASK_FIELDS);
      $task['workedHours'] ??= 0.0;
      $task['isOverdue'] = $projectApi->isOverdue($task['isClosed'], $task['dateDeadline'], $today);
      $task['todo'] = array_map(fn($todo) => $projectApi->formatRecord($todo, self::TODO_FIELDS), $record['TODO'] ?? []);
      $tasks[] = $task;
    }

    return $tasks;
  }

  /**
   * @param ProjectApi $projectApi
   * @param int $idProject
   * @param string $today Date, YYYY-MM-DD.
   *
   * @return array Milestones of the project with the IDs of their tasks and their reports, the newest report first.
   */
  private function loadMilestones(ProjectApi $projectApi, int $idProject, string $today): array
  {
    /** @var Milestone */
    $mMilestone = $this->getModel(Milestone::class);

    /** @var MilestoneReport */
    $mReport = $this->getModel(MilestoneReport::class);

    /** @var MilestoneTask */
    $mMilestoneTask = $this->getModel(MilestoneTask::class);

    $milestones = $projectApi->loadRecords(
      $mMilestone,
      $mMilestone->record->prepareReadQuery(null, 0, [])->where($mMilestone->table . '.id_project', $idProject)->orderBy($mMilestone->table . '.date_due'),
      self::MILESTONE_FIELDS
    );
    $milestoneIds = array_column($milestones, 'id');

    $reports = $projectApi->loadRecords(
      $mReport,
      $mReport->record->prepareReadQuery(null, 0, [])
        ->whereIn($mReport->table . '.id_milestone', $milestoneIds)
        ->orderByDesc($mReport->table . '.date_report')
        ->orderByDesc($mReport->table . '.id'),
      self::REPORT_FIELDS
    );
    $milestoneTasks = $mMilestoneTask->record->whereIn('id_milestone', $milestoneIds)->get()->toArray();

    foreach ($milestones as $key => $milestone) {
      $milestoneReports = [];
      foreach ($reports as $report) {
        if ($report['idMilestone'] !== $milestone['id']) continue;
        unset($report['idMilestone']);
        $milestoneReports[] = $report;
      }

      $milestones[$key]['isOverdue'] = $projectApi->isOverdue($milestone['isClosed'], $milestone['dateDue'], $today);
      $milestones[$key]['progressPercent'] = $milestoneReports[0]['progressPercent'] ?? null;
      $milestones[$key]['taskIds'] = array_values(array_map(
        fn($row) => (int) $row['id_task'],
        array_filter($milestoneTasks, fn($row) => (int) $row['id_milestone'] === $milestone['id'])
      ));
      $milestones[$key]['reports'] = $milestoneReports;
    }

    return $milestones;
  }

  /**
   * @param int[] $taskIds
   *
   * @return array<int, array{idUser: int, user: string, workedHours: float, chargeableHours: float}> Hours from worksheets,
   *   chargeable if both the task and the worksheet activity are chargeable.
   */
  private function loadWorkedByUser(array $taskIds): array
  {
    if (count($taskIds) == 0) return [];

    $activities = $this->getModel(Activity::class)->table;
    $tasks = $this->getModel(Task::class)->table;
    $users = $this->getModel(User::class)->table;

    $rows = $this->db()->fetchAll('
      select
        `a`.`id_worker` as `id`,
        coalesce(
          nullif(trim(concat(ifnull(`u`.`first_name`, ""), " ", ifnull(`u`.`last_name`, ""))), ""),
          `u`.`nick`,
          ""
        ) as `name`,
        sum(ifnull(`a`.`worked_hours`, 0)) as `worked_hours`,
        sum(if(`t`.`is_chargeable` = 1 and `a`.`is_chargeable` = 1, ifnull(`a`.`worked_hours`, 0), 0)) as `chargeable_hours`
      from `' . $activities . '` `a`
      left join `' . $tasks . '` `t` on `t`.`id` = `a`.`id_task`
      left join `' . $users . '` `u` on `u`.`id` = `a`.`id_worker`
      where `a`.`id_task` in (' . implode(',', array_map('intval', $taskIds)) . ')
      group by `a`.`id_worker`, `u`.`first_name`, `u`.`last_name`, `u`.`nick`
      order by `worked_hours` desc
    ');

    return array_map(fn($row) => [
      'idUser' => (int) $row['id'],
      'user' => (string) $row['name'],
      'workedHours' => (float) $row['worked_hours'],
      'chargeableHours' => (float) $row['chargeable_hours'],
    ], $rows);
  }

  /**
   * @param ProjectApi $projectApi
   * @param int $idProject
   *
   * @return array Orders of the project which the user may read. Empty if the user has no access to the Orders app.
   */
  private function loadOrders(ProjectApi $projectApi, int $idProject): array
  {
    /** @var ProjectOrder */
    $mProjectOrder = $this->getModel(ProjectOrder::class);

    /** @var Order */
    $mOrder = $this->getModel(Order::class);

    // prices of orders are not for users without the Orders app
    $ordersApp = $this->appManager()->getApp('Hubleto\\App\\Community\\Orders');
    if ($ordersApp === null || !$this->permissionsManager()->isAppPermittedForActiveUser($ordersApp)) return [];

    $orderIds = $mProjectOrder->record->where('id_project', $idProject)->pluck('id_order')->toArray();

    return $projectApi->loadRecords(
      $mOrder,
      $mOrder->record->prepareReadQuery(null, 0, [])->whereIn($mOrder->table . '.id', $orderIds)->orderBy($mOrder->table . '.id'),
      self::ORDER_FIELDS
    );
  }

  /**
   * @param int $idWorkflow
   *
   * @return array<int, array{id: int, name: string}> All steps (phases) of the workflow, in their order.
   */
  private function loadWorkflowSteps(int $idWorkflow): array
  {
    /** @var WorkflowStep */
    $mWorkflowStep = $this->getModel(WorkflowStep::class);

    $steps = [];
    foreach ($mWorkflowStep->record->where('id_workflow', $idWorkflow)->orderBy('order')->get() as $step) {
      $steps[] = ['id' => (int) $step->id, 'name' => (string) $step->name];
    }
    return $steps;
  }

}
