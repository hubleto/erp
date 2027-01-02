<?php

namespace Hubleto\App\Community\Projects\Services;

/**
 * Shared code of the API controllers ListProjects and GetProject: returned fields and their types.
 */
class ProjectApi extends \Hubleto\Erp\Core
{

  /** Fields of a project returned by ListProjects and GetProject: name => [column, type]. */
  public const PROJECT_FIELDS = [
    'id' => ['id', 'integer'],
    'identifier' => ['identifier', 'string'],
    'title' => ['title', 'string'],
    'idCustomer' => ['id_customer', 'integer'],
    'customer' => ['_LOOKUP[id_customer]', 'string'],
    'idOwner' => ['id_owner', 'integer'],
    'owner' => ['_LOOKUP[id_owner]', 'string'],
    'idManager' => ['id_manager', 'integer'],
    'manager' => ['_LOOKUP[id_manager]', 'string'],
    'idMainDeveloper' => ['id_main_developer', 'integer'],
    'mainDeveloper' => ['_LOOKUP[id_main_developer]', 'string'],
    'idProjectManager' => ['id_project_manager', 'integer'],
    'projectManager' => ['_LOOKUP[id_project_manager]', 'string'],
    'idAccountManager' => ['id_account_manager', 'integer'],
    'accountManager' => ['_LOOKUP[id_account_manager]', 'string'],
    'idWorkflowStep' => ['id_workflow_step', 'integer'],
    'workflowStep' => ['_LOOKUP[id_workflow_step]', 'string'],
    'priority' => ['priority', 'integer'],
    'dateStart' => ['date_start', 'string'],
    'dateDeadline' => ['date_deadline', 'string'],
    'budget' => ['budget', 'number'],
    'averageHourlyCosts' => ['average_hourly_costs', 'number'],
    'isClosed' => ['is_closed', 'boolean'],
    'dateCreated' => ['date_created', 'string'],
  ];

  /**
   * Converts a loaded record to the format returned by the API.
   *
   * @param array $record Record loaded from the database.
   * @param array<string, array{0: string, 1: string}> $fields Returned fields: name => [column, type].
   *
   * @return array<string, mixed>
   */
  public function formatRecord(array $record, array $fields): array
  {
    $result = [];
    foreach ($fields as $name => [$column, $type]) {
      $value = $record[$column] ?? null;
      $result[$name] = match (true) {
        $type === 'boolean' => (bool) $value,
        $value === null => null,
        $type === 'integer' => (int) $value,
        $type === 'number' => (float) $value,
        default => trim((string) $value),
      };
    }
    return $result;
  }

  /**
   * Returns formatted records of a query which the user may read.
   *
   * @param \Hubleto\Erp\Model $model Model of the records.
   * @param mixed $query Query prepared by prepareReadQuery() of the model.
   * @param array<string, array{0: string, 1: string}> $fields Returned fields, see formatRecord().
   *
   * @return array<int, array<string, mixed>>
   */
  public function loadRecords(\Hubleto\Erp\Model $model, mixed $query, array $fields): array
  {
    $records = [];
    foreach ($query->get()->toArray() as $record) {
      if ($model->getPermissions($record)[1]) $records[] = $this->formatRecord($record, $fields);
    }
    return $records;
  }

  /**
   * Returns TRUE if an open record is after its deadline.
   *
   * @param bool $isClosed
   * @param string|null $deadline Date, YYYY-MM-DD.
   * @param string $today Date, YYYY-MM-DD.
   *
   * @return bool
   */
  public function isOverdue(bool $isClosed, ?string $deadline, string $today): bool
  {
    return !$isClosed && !empty($deadline) && $deadline < $today;
  }

}
