<?php

namespace Hubleto\App\Community\Calendar;

use Hubleto\App\Community\Calendar\Models\Activity;
use Hubleto\App\Community\Calendar\Models\SharedCalendar;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   * 
   */
  public function init(): void
  {
    parent::init();

    // routes
    $this->getService(Initializers\Routes::class)->init($this);

    // settings (Settings app)
    $this->getService(Initializers\Settings::class)->init($this);

    // boards of dashboards (Dashboards app)
    $this->getService(Initializers\Dashboards::class)->init($this);

    // calendars (Calendar app)
    $this->getService(Initializers\Calendars::class)->init($this);

    // triggers, actions and examples of automats (Automat app)
    $this->getService(Initializers\Automats::class)->init($this);

    // app menu (Desktop app)
    $this->getService(Initializers\Desktop::class)->init($this);
  }

  /**
   * [Description for installApp]
   *
   * @param int $round
   * 
   * @return void
   * 
   */
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $mActivity = $this->getModel(Activity::class);
      $mActivity->upgradeSchema();
      $mSharedCalendar = $this->getModel(SharedCalendar::class);
      $mSharedCalendar->upgradeSchema();
    }
  }

  /**
   * [Description for getSidebarBadgeNumber]
   *
   * @return int
   *
   */
  public function getSidebarBadgeNumber(): int
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    return
      $counter->missedIncompleteActivities(null)
    ;
  }

  public function getInitialView(): string
  {
    $initialView = $this->config()->getAsString('apps/Hubleto\\App\\Community\\Calendar/initialView', 'timeGridWeek');
    if (!in_array($initialView, ['timeGridDay', 'timeGridWeek', 'dayGridMonth', 'listYear'])) $initialView = 'timeGridWeek';
    return $initialView;
  }

  public function setInitialView(string $initialView): void
  {
    if (!in_array($initialView, ['timeGridDay', 'timeGridWeek', 'dayGridMonth', 'listYear'])) $initialView = 'timeGridWeek';
    $this->config()->save('apps/Hubleto\\App\\Community\\Calendar/initialView', $initialView);
  }

  /**
   * Ids of users who can view calendars and activities of other users. Administrators choose them in the settings.
   *
   * @return array<int>
   */
  public function getUsersPermittedToViewOtherCalendars(): array
  {
    $savedIds = $this->config()->getAsString('apps/Hubleto\\App\\Community\\Calendar/usersPermittedToViewOtherCalendars', '');

    $idUsers = [];
    foreach (explode(',', $savedIds) as $savedId) {
      $idUser = (int) $savedId;
      if ($idUser > 0) $idUsers[] = $idUser;
    }

    return $idUsers;
  }

  public function setUsersPermittedToViewOtherCalendars(array $idUsers): void
  {
    $validIds = [];
    foreach ($idUsers as $idUser) {
      if ((int) $idUser > 0) $validIds[] = (int) $idUser;
    }

    $configPath = 'apps/Hubleto\\App\\Community\\Calendar/usersPermittedToViewOtherCalendars';
    $this->config()->set($configPath, implode(',', $validIds));
    $this->config()->save($configPath, implode(',', $validIds));
  }

  public function activeUserCanViewOtherCalendars(): bool
  {
    return in_array($this->authProvider()->getUserId(), $this->getUsersPermittedToViewOtherCalendars());
  }

}
