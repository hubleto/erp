<?php declare(strict_types=1);

namespace Hubleto\App\Community\Notifications\EventListeners;

class EmailNotifications extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{

  public function onSendEmailNotification(string $template, array $vars): void
  {
    // TBD...
  }

}