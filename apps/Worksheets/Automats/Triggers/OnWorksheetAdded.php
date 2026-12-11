<?php declare(strict_types=1);

namespace Hubleto\App\Community\Worksheets\Automats\Triggers;

use Hubleto\App\Community\Automat\Services\Runner;
use Hubleto\App\Community\Worksheets\Models\Activity;

/**
 * Trigger `onWorksheetAdded`: a user added a record (activity) to the worksheet.
 * The event is fired by Models/Activity::onAfterCreate().
 *
 * Conditions and actions get `updatedRecord` = the added activity, including related records
 * (WORKER, TASK, TYPE), with `updatedModel` = Activity.
 *
 * Registered in Integrations/Automat.php of the app (Automat Services\Integrations::addTrigger()). Used only when the Automat app is enabled.
 */
class OnWorksheetAdded extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{
  const TRIGGER = 'onWorksheetAdded';

  /**
   * @param array $activity The created activity.
   */
  public function onWorksheetAdded(array $activity): void
  {
    $idActivity = (int) ($activity['id'] ?? 0);
    if ($idActivity <= 0) return;

    /** @var Runner */
    $runner = $this->getService(Runner::class);

    $runner->run(self::TRIGGER, Activity::class, [
      'updatedModel' => Activity::class,
      'updatedRecord' => $runner->loadRecord(Activity::class, $idActivity, $activity),
    ]);
  }

}
