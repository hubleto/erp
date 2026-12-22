<?php

namespace Hubleto\App\Community\Mail\Controllers;

use Hubleto\App\Community\Mail\Models\Mail;

/**
 * Sends again the e-mails whose sending failed (Mail > Failed to send).
 */
class ResendFailed extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'failed', 'content' => $this->translate('Failed to send') ],
    ]);
  }

  public function prepareView(): void
  {
    $maxMailsToSend = $this->router()->urlParamAsInteger('maxMailsToSend', 10);
    if ($maxMailsToSend < 1) $maxMailsToSend = 1;
    if ($maxMailsToSend > 30) $maxMailsToSend = 30;

    parent::prepareView();

    /** @var Mail */
    $mMail = $this->getModel(Mail::class);
    $result = $mMail->resendFailed($maxMailsToSend);

    $this->viewParams['sent'] = $result['sent'];
    $this->viewParams['failed'] = $result['failed'];
    $this->viewParams['log'] = $result['log'];

    $this->setView('@Hubleto:App:Community:Mail/ResendFailed.twig');
  }

}
