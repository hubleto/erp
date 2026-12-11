<?php

namespace Hubleto\App\Community\Notifications;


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

    $this->router()->get([
      '/^notifications\/?$/' => Controllers\Notifications::class,
      '/^notifications\/settings\/?$/' => Controllers\Settings::class,
      '/^notifications\/api\/mark-as-read\/?$/' => Controllers\Api\MarkAsRead::class,
      '/^notifications\/api\/mark-as-unread\/?$/' => Controllers\Api\MarkAsUnread::class,
    ]);

    $this->cronManager()->addCron(Crons\DailyDigest::class);

    $this->eventManager()->addEventListener(
      'onModelAfterUpdate',
      $this->getService(EventListeners\NotifyUpdatedRecord::class)
    );

    $this->eventManager()->addEventListener(
      'onSendEmailNotification',
      $this->getService(EventListeners\EmailNotifications::class)
    );

    /** @var \Hubleto\App\Community\Settings\Loader */
    $settingsApp = $this->appManager()->getApp(\Hubleto\App\Community\Settings\Loader::class);
    $settingsApp->addSetting($this, [
      'title' => $this->translate('Notifications'),
      'icon' => 'fas fa-bell',
      'url' => 'notifications/settings',
    ]);

    // triggers, actions and examples of automats (Automat app)
    $this->getService(Automats::class)->init($this);
  }

  /**
   * [Description for upgradeSchema]
   *
   * @param int $round
   * 
   * @return void
   * 
   */
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\Notification::class)->upgradeSchema();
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
    return $this->getService(Counter::class)->myUnread();
  }

  /**
   * [Description for renderSecondSidebar]
   *
   * @return string
   *
   */
  public function renderSecondSidebar(): string
  {
    return '
      ' . $this->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->secondSidebarButton('notifications/settings', 'fas fa-cog', 'Settings') . '
      </div>
    ';
  }

  // /**
  //  * [Description for getNotificationsCount]
  //  *
  //  * @return int
  //  * 
  //  */
  // public function getNotificationsCount(): int
  // {
  //   $mNotification = $this->getModel(Models\Notification::class);
  //   return $mNotification->record->prepareReadQuery()
  //     ->where('id_to', $this->authProvider()->getUserId())
  //     ->whereNull('datetime_read')
  //     ->count()
  //   ;
  // }

  // /**
  //  * [Description for send]
  //  *
  //  * @param int $category
  //  * @param array $tags
  //  * @param int $idTo
  //  * @param string $subject
  //  * @param string $body
  //  * @param string $color
  //  * @param int $priority
  //  * 
  //  * @return array
  //  * 
  //  */
  // public function send(
  //   int $category,
  //   array $tags,
  //   int $idTo,
  //   string $subject,
  //   string $body,
  //   string $color = '',
  //   int $priority = 0
  // ): array {
  //   $user = $this->authProvider()->getUser();
  //   $idUser = $user['id'] ?? 0;

  //   if ($idTo > 0) {
  //     $mNotification = $this->getModel(Models\Notification::class);
  //     $notification = $mNotification->record->create([
  //       'priority' => $priority,
  //       'category' => $category,
  //       'tags' => json_encode($tags),
  //       'datetime_sent' => date('Y-m-d H:i:s'),
  //       'id_from' => $idUser,
  //       'id_to' => $idTo,
  //       'subject' => $subject,
  //       'body' => $body,
  //       'color' => $color,
  //     ])->toArray();
  //   }

  //   return $notification;
  // }

}
