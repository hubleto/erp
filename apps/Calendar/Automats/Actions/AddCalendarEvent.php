<?php

namespace Hubleto\App\Community\Calendar\Automats\Actions;

use Hubleto\App\Community\Automat\Interfaces\AutomatActionInterface;
use Hubleto\App\Community\Automat\Services\ActionHelper;
use Hubleto\App\Community\Calendar\Services\ActivityManager;
use Hubleto\Erp\Core;

/**
 * Adds an all-day event to the calendar (Calendar app).
 *
 * Arguments:
 *   - subject: subject of the event. Default is 'Follow up: <automat name>'.
 *   - description: optional. A link to the saved record is appended automatically.
 *   - daysFromNow: number of days from today to the day of the event. Default is 0 (today).
 *   - idResponsible: ID of the user responsible for the event (owner). Default is the user who triggered the automat.
 */
class AddCalendarEvent extends Core implements AutomatActionInterface
{

  public function execute(array $arguments): void
  {
    /** @var ActionHelper */
    $helper = $this->getService(ActionHelper::class);

    if (!$helper->requireApp($this, 'Calendar')) return;

    $idResponsible = $helper->userArgument($arguments, 'idResponsible');
    if ($idResponsible <= 0) {
      $helper->log($this, 'warning', 'no responsible user (no user is signed in and none is set), no event was added.');
      return;
    }

    $subject = $helper->stringArgument($arguments, 'subject', $this->translate('Follow up') . ': ' . $helper->automatName($arguments));
    $description = $helper->appendRecordLink($helper->stringArgument($arguments, 'description'), $arguments);

    /** @var ActivityManager */
    $activityManager = $this->getService(ActivityManager::class);
    $activityManager->createActivity(
      $subject,
      $description,
      $helper->dateFromNowArgument($arguments, 'daysFromNow', 0),
      $idResponsible
    );
  }

}
