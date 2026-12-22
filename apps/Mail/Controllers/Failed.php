<?php

namespace Hubleto\App\Community\Mail\Controllers;

/**
 * E-mails whose sending failed (datetime_send_failed is set and the e-mail was not sent).
 */
class Failed extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'failed', 'content' => $this->translate('Failed to send') ],
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();

    $this->setView('@Hubleto:App:Community:Mail/Failed.twig');
  }

}
