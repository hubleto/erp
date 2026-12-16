<?php

namespace Hubleto\App\Community\Mail\Controllers\Api;

class MarkAsRead extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idAccount' => ['type' => 'integer', 'description' => 'ID of the mail account.'],
    'idMailbox' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the mailbox.'],
    'idMail' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the mail.'],
  ];

  public function renderJson(): array
  {
    $idAccount = $this->router()->urlParamAsInteger('idAccount');
    $idMailbox = $this->router()->urlParamAsInteger('idMailbox');
    $idMail = $this->router()->urlParamAsInteger('idMail');

    $mMail = $this->getModel(\Hubleto\App\Community\Mail\Models\Mail::class);
    $mMail->record
      ->where('id', $idMail)
      ->where('id_mailbox', $idMailbox)
      ->update(['datetime_read' => date('Y-m-d H:i:s')]);

    return ['success' => true];
  }

}
