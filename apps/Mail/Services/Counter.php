<?php

namespace Hubleto\App\Community\Mail\Services;

use Hubleto\App\Community\Mail\Models;
use Hubleto\Erp\Core;

class Counter extends Core
{

  /**
   * [Description for allUnreadMails]
   *
   * @return int
   * 
   */
  public function allUnreadMails(): int
  {
    /** @var Models\Account */
    $mAccount = $this->getModel(Models\Account::class);

    /** @var Models\Mail */
    $mMail = $this->getModel(Models\Mail::class);

    $accounts = $mAccount->record->with('MAILBOXES')->get();

    $idMailboxes = [];

    foreach ($accounts as $account) {
      if (
        !empty($account->imap_host)
        && !empty($account->imap_port)
        && !empty($account->imap_encryption)
        && !empty($account->imap_username)
        && !empty($account->imap_password)
      ) {
        foreach ($account->MAILBOXES as $mailbox) {
          $idMailboxes[] = $mailbox->id;
        }
      }
    }

    return $mMail->record
      ->whereNull('mails.datetime_read')
      ->where('mails.id_mailbox', '>', 0)
      ->whereIn('mails.id_mailbox', $idMailboxes)
      ->count()
    ;
  }

}
