<?php

namespace Hubleto\App\Community\Calendar\Extendibles;

use Hubleto\App\Community\Calendar\Automats\Actions\AddCalendarEvent;

/**
 * Actions of the Calendar app for automats (Automat app).
 * See Extendibles/AutomatActions.php of the Automat app for the format.
 */
class AutomatActions extends \Hubleto\Framework\Extendible
{

  public function getItems(): array
  {
    return [
      [
        'action' => AddCalendarEvent::class,
        'title' => $this->app->translate('Add a calendar event'),
        'icon' => 'fas fa-calendar-plus',
        'description' => $this->app->translate(
          'Adds an all-day event to the calendar. The responsible user is the user who triggered the automat '
          . '(saved the record or signed in), unless you select another user. A link to the saved record is added to the description of the event.'
        ),
        'arguments' => [
          [
            'name' => 'subject',
            'title' => $this->app->translate('Subject'),
            'placeholder' => $this->app->translate('e.g. Call the customer'),
            'hint' => $this->app->translate('Optional. Default is "Follow up: <name of the automat>".'),
            'emptyText' => $this->app->translate('Follow up: <name of the automat>'),
          ],
          [
            'name' => 'description',
            'title' => $this->app->translate('Description'),
            'placeholder' => $this->app->translate('e.g. Ask about the offer.'),
          ],
          [
            'name' => 'daysFromNow',
            'title' => $this->app->translate('Days from now'),
            'placeholder' => '0',
            'hint' => $this->app->translate('Optional. Number of days from today to the day of the event. Default is 0 (today).'),
            'emptyText' => '0',
          ],
          [
            'name' => 'idResponsible',
            'title' => $this->app->translate('Responsible'),
            'type' => 'user',
            'hint' => $this->app->translate('Optional. Default is the user who triggered the automat.'),
            'emptyText' => $this->app->translate('the user who triggered the automat'),
          ],
        ],
        'summary' => $this->app->translate('add calendar event "{subject}" for {idResponsible}, in {daysFromNow} days'),
      ],
    ];
  }

}
