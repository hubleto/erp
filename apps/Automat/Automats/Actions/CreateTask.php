<?php

namespace Hubleto\App\Community\Automat\Automats\Actions;

use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;
use Hubleto\App\Community\Automat\Services\ActionHelper;
use Hubleto\App\Community\Tasks\Services\Manager as TasksManager;
use Hubleto\Erp\Core;

/**
 * Creates a task (Tasks app).
 *
 * Arguments:
 *   - title: title of the task. Default is 'Follow up: <automat name>'.
 *   - description: optional. A link to the saved record is appended automatically.
 *   - deadlineInDays: number of days from today to the deadline. Default is 7.
 *   - idDeveloper: ID of the developer. Default is the user who triggered the automat.
 *   - idTester: ID of the tester. Default is the user who triggered the automat.
 */
class CreateTask extends Core implements AutomatActionInterface
{

  public function execute(array $arguments): void
  {
    /** @var ActionHelper */
    $helper = $this->getService(ActionHelper::class);

    if (!$helper->requireApp($this, 'Tasks')) return;

    $idDeveloper = $helper->userArgument($arguments, 'idDeveloper');
    $idTester = $helper->userArgument($arguments, 'idTester');

    if ($idDeveloper <= 0 || $idTester <= 0) {
      $helper->log($this, 'warning', 'no developer or tester (no user is signed in and none is set), no task was created.');
      return;
    }

    $title = $helper->stringArgument($arguments, 'title', $this->translate('Follow up') . ': ' . $helper->automatName($arguments));
    $description = $helper->appendRecordLink($helper->stringArgument($arguments, 'description'), $arguments);

    /** @var TasksManager */
    $tasksManager = $this->getService(TasksManager::class);
    $tasksManager->createTask($title, $description, $idDeveloper, $idTester, [
      'date_deadline' => $helper->dateFromNowArgument($arguments, 'deadlineInDays', 7),
    ]);
  }

}
