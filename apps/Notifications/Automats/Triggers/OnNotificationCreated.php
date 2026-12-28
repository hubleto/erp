<?php declare(strict_types=1);

namespace Hubleto\App\Community\Notifications\Automats\Triggers;

use Hubleto\App\Community\Automat\Services\Runner;
use Hubleto\App\Community\Notifications\Models\Notification;

class OnNotificationCreated extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{
  const TRIGGER = 'onNotificationCreated';

  /**
   * @param array $notification Notification record.
   */
  public function onNotificationCreated(array $notification): void
  {
    $idNotification = (int) ($notification['id'] ?? 0);
    if ($idNotification <= 0) return;

    /** @var Runner */
    $runner = $this->getService(Runner::class);

    $runner->run(self::TRIGGER, Notification::class, [
      'updatedModel' => Notification::class,
      'updatedRecord' => $runner->loadRecord(Notification::class, $idNotification, $notification),
      'notification' => $notification,
    ]);
  }

}
