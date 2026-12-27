<?php

namespace Hubleto\App\Community\Notifications\Controllers\Api;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Notifications\Services\Sender;

class AddNotification extends \Hubleto\Erp\Controllers\ApiController
{

  public bool $restAccessEnabled = true;

  public array $parameters = [
    'model' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the notification.'],
    'recordId' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the notification.'],
    'recipientEmail' => ['type' => 'string', 'required' => true, 'description' => 'ID of the notification.'],
    'subject' => ['type' => 'string', 'required' => true, 'description' => 'ID of the notification.'],
    'body' => ['type' => 'string', 'required' => true, 'description' => 'ID of the notification.'],
    'color' => ['type' => 'string', 'required' => true, 'description' => 'ID of the notification.'],
  ];

  public function renderJson(): array
  {

    $model = $this->router()->urlParamAsString('model', '');
    $recordId = $this->router()->urlParamAsInteger('recordId', 0);
    $recipientEmail = $this->router()->urlParamAsString('recipientEmail', '');
    $subject = $this->router()->urlParamAsString('subject', '');
    $body = $this->router()->urlParamAsString('body', '');
    $color = $this->router()->urlParamAsString('color', '');

    $idRecipient = 0;

    $mUser = $this->getModel(User::class);
    $recipient = $mUser->record->where('email', $recipientEmail)->first()?->toArray();

    if ($recipient && $recipient['id'] > 0) $idRecipient = $recipient['id'];

    if ($idRecipient <= 0) throw new \Exception('Unknown recipient.');

    /** @var Sender */
    $sender = $this->getService(Sender::class);

    $result = $sender->send(
      0, // category
      [], // tags
      $model,
      $recordId,
      $idRecipient,
      $subject,
      $body,
      '',
      $color
    );

    if ($result) {
      return ['status' => 'success'];
    } else {
      return ['status' => 'error'];
    }
  }

}
