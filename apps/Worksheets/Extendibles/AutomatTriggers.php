<?php

namespace Hubleto\App\Community\Worksheets\Extendibles;

use Hubleto\App\Community\Worksheets\Automats\Triggers\OnWorksheetAdded;
use Hubleto\App\Community\Worksheets\Models\Activity;

/**
 * Triggers of automats provided by the Worksheets app. Used only when the Automat app is enabled.
 * See Extendibles/AutomatTriggers.php of the Automat app for the format.
 */
class AutomatTriggers extends \Hubleto\Framework\Extendible
{

  public function getItems(): array
  {
    return [
      [
        'trigger' => OnWorksheetAdded::TRIGGER,
        'listener' => OnWorksheetAdded::class,
        'title' => $this->app->translate('A worksheet record is added'),
        'icon' => 'fas fa-business-time',
        'description' => $this->app->translate(
          'A user adds a record (worked hours) to the worksheet. '
          . 'The saved record is the added activity, including the worker, task and type.'
        ),
        'summary' => $this->app->translate('a record is added to the worksheet'),
        'model' => Activity::class,
        'arguments' => [
          [ 'name' => 'updatedRecord', 'description' => $this->app->translate('The added activity (worker, task, type, day, worked hours, ...).') ],
        ],
        'noConditionsText' => $this->app->translate('No conditions yet. Without conditions, the actions run every time any user adds a record to the worksheet.'),
      ],
    ];
  }

}
