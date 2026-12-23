<?php

namespace Hubleto\App\Community\Mail\Crons;

use Hubleto\App\Community\Mail\Models\Mail;

class SendMails extends \Hubleto\Erp\Cron
{
  public string $schedulingPattern = '*/5 * * * *';
  public int $maxMailsToSend = 10;

  /**
   * An e-mail which failed to be sent this many times is not sent by the cron any more,
   * so that it does not block the other e-mails (F-074). It stays in Mail > Failed to send
   * and can be sent again by hand (Resend failed). Configuration: apps/<Mail>/maxSendAttempts.
   */
  public int $maxSendAttempts = 3;

  public function run(): void
  {

    /** @var Mail */
    $mMail = $this->getModel(Mail::class);

    $maxMailsToSend = $this->maxMailsToSend;
    if ($maxMailsToSend > 30) $maxMailsToSend = 30;

    $maxSendAttempts = $this->maxSendAttempts;
    $mailApp = $this->appManager()->getApp(\Hubleto\App\Community\Mail\Loader::class);
    if ($mailApp && $mailApp->configAsInteger('maxSendAttempts') > 0) {
      $maxSendAttempts = $mailApp->configAsInteger('maxSendAttempts');
    }

    $mailsToSendQuery = $mMail->record->prepareReadQuery()
      ->whereNull('datetime_sent')
      ->where('datetime_scheduled_to_send', '<=', date('Y-m-d H:i:s'))
      ->where(function ($q) use ($maxSendAttempts) {
        $q->whereNull('send_attempts')->orWhere('send_attempts', '<', $maxSendAttempts);
      })
    ;

    $mailsGivenUp = $mMail->record
      ->whereNull('datetime_sent')
      ->where('send_attempts', '>=', $maxSendAttempts)
      ->count()
    ;

    $mailsScheduledCount = $mailsToSendQuery->count();

    $mailsToSend = $mailsToSendQuery
      ->with('ACCOUNT')
      ->with('MAILBOX')
      // new e-mails first, then those which already failed (F-074)
      ->orderBy('send_attempts')
      ->orderBy('datetime_scheduled_to_send')
      ->orderBy('id')
      ->limit($maxMailsToSend) // cron is launched each minute; send max 3 emails per minute
      ->get()
    ;

    $this->logger()->info('SendMails: sending ' . $mailsToSend->count() . ' mails (maxMailsToSend = ' . $this->maxMailsToSend . ', total mails scheduled = ' . $mailsScheduledCount . ', not sent any more after ' . $maxSendAttempts . ' failed attempts = ' . $mailsGivenUp . ')');

    foreach ($mailsToSend as $mail) {
      try {
        $mMail->send($mail->toArray());
        $this->logger()->info('Email `' . $mail['subject'] . '` to `' . $mail['to'] . '` sent successfully.');
        sleep(3); // waiting to avoid spam blacklisting
      } catch (\Exception $e) {
        $this->logger()->error('Failed to send email `' . $mail['subject'] . '` to `' . $mail['to'] . '`: ' . $e->getMessage());
      }
    }

  }

}
