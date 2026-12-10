<?php

namespace Hubleto\App\Community\Automat\Automats\Actions;

use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;
use Hubleto\App\Community\Automat\Services\ActionHelper;
use Hubleto\App\Community\Tasks\Services\Manager as TasksManager;
use Hubleto\Erp\Core;

/**
 * Creates a task (Tasks app) and assigns it to the user who saved the record
 * (for the onAfterUserSignIn trigger: the user who signed in).
 *
 * Arguments:
 *   - title: title of the task. Default is 'Follow up: <automat name>'.
 *   - description: optional. A link to the saved record is appended automatically.
 *   - deadlineInDays: optional, number of days from today. Default is 0 (today).
 */
class CreateTask extends Core implements AutomatActionInterface
{

  public function execute(array $arguments): void
  {
    /** @var ActionHelper */
    $helper = $this->getService(ActionHelper::class);

    if (!$helper->requireApp($this, 'Tasks')) return;

    $idUser = (int) $this->authProvider()->getUserId();
    if ($idUser <= 0) {
      $helper->log($this, 'warning', 'no signed-in user to assign the task to, no task was created.');
      return;
    }

    $title = $helper->stringArgument($arguments, 'title', $this->translate('Follow up') . ': ' . $helper->automatName($arguments));
    $description = $helper->stringArgument($arguments, 'description');

    $recordUrl = $helper->updatedRecordUrl($arguments);
    if ($recordUrl != '') {
      $description = trim($description . "\n\n" . $this->translate('Related record') . ': ' . $recordUrl);
    }

    $deadlineInDays = max(0, $helper->intArgument($arguments, 'deadlineInDays'));

    /** @var TasksManager */
    $tasksManager = $this->getService(TasksManager::class);
    $tasksManager->createTask($title, $description, $idUser, [
      'date_deadline' => date('Y-m-d', strtotime('+' . $deadlineInDays . ' days')),
    ]);
  }

}
