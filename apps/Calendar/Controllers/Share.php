<?php

namespace Hubleto\App\Community\Calendar\Controllers;

use Hubleto\App\Community\Calendar\Models\RecordManagers\SharedCalendar;

class Share extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      // [ 'url' => 'calendar', 'content' => $this->translate('Calendar') ],
      [ 'url' => 'calendar/share', 'content' => $this->translate('Share') ],
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();

    /** @var \Hubleto\App\Community\Calendar\Services\Integrations $calendarIntegrations */
    $calendarIntegrations = $this->getService(\Hubleto\App\Community\Calendar\Services\Integrations::class);

    $mSharedCalendar = new SharedCalendar();

    foreach ($calendarIntegrations->getCalendarsSorted() as $source => $calendar) {
      $calendarConfig = $calendar->getCalendarConfig();
      $calendarConfig['color'] = $calendar->getColor();
      $calendarConfig['shared'] = $mSharedCalendar->where('calendar', $source)->count();
      $this->viewParams["calendarConfigs"][$source] = $calendarConfig;
    }
    $this->setView('@Hubleto:App:Community:Calendar/Settings.twig');
  }

}
