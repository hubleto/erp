<?php

namespace Hubleto\App\Community\Notifications\Services;

use Hubleto\App\Community\Notifications\Models\Notification;
use Hubleto\Erp\Core;

class Sender extends Core
{

  /**
   * [Description for send]
   *
   * @param int $category
   * @param array $tags
   * @param int $idTo
   * @param string $subject
   * @param string $body
   * @param string $color
   * @param int $priority
   * 
   * @return array
   * 
   */
  public function send(
    int $category,
    array $tags,
    string $model,
    int $recordId,
    int $idTo,
    string $subject,
    string $body,
    string $url = '',
    string $color = '',
    int $priority = 0
  ): array|bool {
    $idUser = $this->authProvider()->getUserId();

    if ($idUser > 0 && $idTo > 0 && $idTo != $idUser) {
      $mNotification = $this->getModel(Notification::class);
      $notification = $mNotification->record->create([
        'priority' => $priority,
        'category' => $category,
        'tags' => json_encode($tags),
        'datetime_sent' => date('Y-m-d H:i:s'),
        'id_from' => $idUser,
        'id_to' => $idTo,
        'subject' => $subject,
        'body' => $body,
        'url' => $url,
        'color' => $color,
        'model' => $model,
        'record_id' => $recordId,
      ])->toArray();

      $this->eventManager()->fire(
        'onNotificationCreated',
        [ $notification->toArray() ]
      );

      return $notification;
    } else {
      return false;
    }

  }

}
