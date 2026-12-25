<?php

namespace Hubleto\App\Community\Mail\Controllers\Api;

/**
 * Sends an unsent outgoing e-mail by hand, also one that failed (F-083).
 */
class Send extends \Hubleto\Erp\Controllers\ApiController
{
  public function renderJson(): array
  {
    $idMail = $this->router()->urlParamAsInteger('idMail');

    /** @var \Hubleto\App\Community\Mail\Models\Mail */
    $mMail = $this->getModel(\Hubleto\App\Community\Mail\Models\Mail::class);
    return $mMail->sendByHand($idMail);
  }
}
