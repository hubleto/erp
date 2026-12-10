<?php

namespace Hubleto\App\Community\Worksheets\Extendibles;

use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Worksheets\Automats\Triggers\OnWorksheetAdded;
use Hubleto\App\Community\Worksheets\Models\Activity;

/**
 * Examples of automats for worksheets. See Automat app, Extendibles/AutomatExamples.php.
 */
class AutomatExamples extends \Hubleto\Framework\Extendible
{
  public function getItems(): array
  {
    return [
      [
        'name' => $this->app->translate('Notify about worksheet records'),
        'title' => $this->app->translate('Send an email to the administrator when a worksheet record is added'),
        'description' => $this->app->translate(
          'Every time a user adds a record to the worksheet, administrators receive an email with the details '
          . 'of the record (worker, task, type, day, worked hours, description). '
          . 'Add a condition (e.g. field "worked_hours" is greater than 8) to be notified only about unusual records.'
        ),
        'trigger' => OnWorksheetAdded::TRIGGER,
        'model' => Activity::class,
        'conditions' => [],
        'actions' => [
          [ 'action' => SendEmailToAdministrator::class, 'arguments' => [ 'subject' => $this->app->translate('A worksheet record was added') ] ],
        ],
      ],
    ];
  }
}
