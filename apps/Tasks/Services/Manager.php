<?php

namespace Hubleto\App\Community\Tasks\Services;

use Hubleto\App\Community\Tasks\Models\Task;
use Hubleto\App\Community\Workflow\Models\Workflow;
use Hubleto\Erp\Core;

/**
 * Service for working with tasks from other apps.
 *
 * Usage:
 *   $this->getService(\Hubleto\App\Community\Tasks\Services\Manager::class)->createTask('Call the customer', '', $idUser);
 */
class Manager extends Core
{

  /**
   * Creates a task assigned to the given user (as both developer and tester).
   * The task gets the default workflow of the 'tasks' group, the same as a task created in the UI.
   *
   * @param string $title
   * @param string $description
   * @param int $idUser User the task is assigned to.
   * @param array $data Values of other columns (e.g. date_deadline, priority, id_customer). They override the defaults.
   *
   * @return array Created task.
   */
  public function createTask(string $title, string $description, int $idUser, array $data = []): array
  {
    if (trim($title) == '') throw new \Exception('Cannot create a task without a title.');
    if ($idUser <= 0) throw new \Exception('Cannot create a task without a user to assign it to.');

    $task = array_merge([
      'title' => $title,
      'description' => $description,
      'id_developer' => $idUser,
      'id_tester' => $idUser,
      'date_created' => date('Y-m-d H:i:s'),
      'date_start' => date('Y-m-d'),
      'date_deadline' => date('Y-m-d'),
      'is_closed' => false,
    ], $data);

    if ($this->appManager()->getCommunityApp('Workflow')) {
      /** @var Workflow */
      $mWorkflow = $this->getModel(Workflow::class);
      $task = $mWorkflow->applyDefaultWorkflow($task, 'tasks');
    }

    /** @var Task */
    $mTask = $this->getModel(Task::class);

    return $mTask->record->recordCreate($task);
  }

}
