<?php

namespace Hubleto\App\Community\Mail;

use Hubleto\App\Community\Mail\Models\Account;
use Hubleto\App\Community\Mail\Models\Mail;

class Loader extends \Hubleto\Erp\App
{
  public array $templateVariables = [];

  /**
   * Inits the app: adds routes, settings, calendars, event listeners, menu items, ...
   *
   * @return void
   * 
   */
  public function init(): void
  {
    parent::init();

    $this->router()->get([
      '/^mail\/?(?<idMailbox>\d+)?\/?$/' => Controllers\Home::class,
      '/^mail\/?(?<idMailbox>\d+)\/?(?<recordId>\d+)?\/?$/' => Controllers\Home::class,

      '/^mail\/accounts\/?(?<idAccount>\d+)?\/?$/' => Controllers\Accounts::class,
      '/^mail\/accounts\/add\/?$/' => ['controller' => Controllers\Accounts::class, 'vars' => ['recordId' => -1]],

      '/^mail\/scheduled\/?$/' => Controllers\Scheduled::class,
      '/^mail\/scheduled\/send\/?$/' => Controllers\SendScheduled::class,
      '/^mail\/failed\/?$/' => Controllers\Failed::class,
      '/^mail\/failed\/resend\/?$/' => Controllers\ResendFailed::class,
      '/^mail\/sent\/?$/' => Controllers\Sent::class,
      '/^mail\/get\/?$/' => Controllers\Get::class,
      '/^mail\/mailboxes\/?$/' => Controllers\Mailboxes::class,
      // '/^mail\/mails\/(?<idMailbox>\d+)\/?$/' => Controllers\Mails::class,
      // '/^mail\/mails\/add\/?$/' => ['controller' => Controllers\Mails::class, 'vars' => ['recordId' => -1]],
      // '/^mail\/drafts\/?$/' => Controllers\Drafts::class,

      '/^mail\/templates\/?(?<recordId>\d+)?\/?$/' => Controllers\Templates::class,
      '/^mail\/templates\/add\/?$/' => ['controller' => Controllers\Templates::class, 'vars' => ['recordId' => -1]],

      '/^mail\/api\/mark-as-read\/?$/' => Controllers\Api\MarkAsRead::class,
      '/^mail\/api\/mark-as-unread\/?$/' => Controllers\Api\MarkAsUnread::class,
      '/^mail\/api\/send\/?$/' => Controllers\Api\Send::class,
    ]);

    $this->cronManager()->addCron(Crons\GetMails::class);
    $this->cronManager()->addCron(Crons\SendMails::class);

    $this->templateVariables = $this->collectExtendibles('MailTemplateVariables');
    $this->sidebarView = '@Hubleto:App:Community:Mail/Sidebar.twig';
  }

  /**
   * [Description for getSidebarBadgeNumber]
   *
   * @return int
   *
   */
  public function getSidebarBadgeNumber(): int
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    return
      $counter->allUnreadMails()
    ;
  }

  /**
   * Number of e-mails whose sending failed and which were not sent later (Mail > Failed to send).
   */
  public function getFailedEmailsCount(): int
  {
    try {
      /** @var Models\Mail */
      $mMail = $this->getModel(Models\Mail::class);
      return (int) $mMail->record->whereNotNull('datetime_send_failed')->whereNull('datetime_sent')->count();
    } catch (\Throwable $e) {
      return 0; // the migration Mail_0003 is not installed yet
    }
  }

  /**
   * [Description for renderSecondSidebar]
   *
   * @return string
   * 
   */
  public function renderSecondSidebar(): string
  {
    // the failed e-mails are visible at a glance (DD-004 F-028)
    $failedCount = $this->getFailedEmailsCount();

    $activeIdMailbox = $this->router()->urlParamAsInteger('idMailbox');

    /** @var Models\Account */
    $mAccount = $this->getModel(Account::class);

    /** @var Models\Mail */
    $mMail = $this->getModel(Mail::class);

    $accounts = $mAccount->record
      ->whereNotNull('imap_host')
      ->whereNotNull('imap_port')
      ->whereNotNull('imap_encryption')
      ->whereNotNull('imap_username')
      ->whereNotNull('imap_password')
      ->with('MAILBOXES')->get()
    ;

    $accountsHtml = '';
    foreach ($accounts as $account) {
      $accountsHtml .= '
        <div>
          <div class="bg-primary/10 p-1 text-sm">' . $account->name . '</div>
          <div class="list">
      ';

      if (
        empty($account->imap_host)
        || empty($account->imap_port)
        || empty($account->imap_encryption)
        || empty($account->imap_username)
        || empty($account->imap_password)
      ) {
        $accountsHtml .= '
          <div class="badge badge-info text-xs p-1 block">' . $this->translate('Account is not used for receiving emails.') . '</div>
        ';
      } else if (count($account->MAILBOXES) == 0) {
        $accountsHtml .= '
          <div class="badge badge-info text-xs p-1 block">' . $this->translate('Account has no mailboxes.') . '</div>
        ';
      } else {
        foreach ($account->MAILBOXES as $mailbox) {
          $unreadEmailsCount = $mMail->record
            ->where('id_account', $account['id'])
            ->where('id_mailbox', $mailbox['id'])
            ->whereNull('datetime_read')
            ->count()
          ;

          $accountsHtml .= '
            <a
              class="
                btn btn-small btn-list-item
                ' . ($mailbox->id == $activeIdMailbox ? "btn-primary" : "btn-transparent") . '
              "
              href="' . $this->env()->projectUrl . '/mail/' . $mailbox->id . '"
            >
              <span class="text">' . $mailbox->name . '</span>
              ' . ($unreadEmailsCount > 0 ? '
                <div class="badge badge-small badge-red ml-auto mr-1">' . $unreadEmailsCount . '</div>
              ' : '').'
            </a>
          ';
        }
      }
        
      $accountsHtml .= '
          </div>
        </div>
      ';
    }

    return '
      <div class="flex flex-col gap-2">
        <a class="btn btn-square btn-primary-outline" href="' . $this->env()->projectUrl . '/mail">
          <span class="icon"><i class="fas fa-envelope"></i></span>
          <span class="text">' . $this->translate('Mail') . '</span>
        </a>

        ' . $accountsHtml . '

      <div>
        <a
          class="btn btn-small btn-list-item btn-transparent mt-2"
          href="' . $this->env()->projectUrl . '/mail/get"
        >
          <span class="icon"><i class="fas fa-download"></i></span>
          <span class="text">' . $this->translate('Get emails') . '</span>
        </a>
        <a
          class="btn btn-small btn-list-item btn-transparent mt-2"
          href="' . $this->env()->projectUrl . '/mail/scheduled"
        >
          <span class="icon"><i class="fas fa-clock"></i></span>
          <span class="text">' . $this->translate('Scheduled to send') . '</span>
        </a>
        <a
          class="btn btn-small btn-list-item btn-transparent mt-2"
          href="' . $this->env()->projectUrl . '/mail/failed"
        >
          <span class="icon"><i class="fas fa-triangle-exclamation"></i></span>
          <span class="text">' . $this->translate('Failed to send') . '</span>
          ' . ($failedCount > 0 ? '<span class="badge badge-danger ml-auto" title="' . htmlspecialchars($this->translate('Failed to send'), ENT_QUOTES) . '">' . $failedCount . '</span>' : '') . '
        </a>
        <a
          class="btn btn-small btn-list-item btn-transparent mt-2"
          href="' . $this->env()->projectUrl . '/mail/accounts"
        >
          <span class="icon"><i class="fas fa-cog"></i></span>
          <span class="text">' . $this->translate('Manage accounts') . '</span>
        </a>
      </div>

    ';
  }

  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\Account::class)->upgradeSchema();
      $this->getModel(Models\Mailbox::class)->upgradeSchema();
      $this->getModel(Models\Mail::class)->upgradeSchema();
      $this->getModel(Models\Template::class)->upgradeSchema();
      $this->getModel(Models\Index::class)->upgradeSchema();
      $this->getModel(Models\Attachment::class)->upgradeSchema();
    }
  }

  public function parseEmailsFromString(string $emails): array
  {
    $emailsFound = [];
    $emails = str_replace(' ', '', $emails);
    $emails = str_replace(';', ',', $emails);
    foreach (explode(',', $emails) as $email) {
      if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $emailsFound[] = $email;
      }
    }

    return $emailsFound;
  }

  public function getCipherKey(): string
  {
    $key = $this->configAsString('cipherKey');
    if (empty($key)) {
      $this->saveConfig('cipherKey', openssl_random_pseudo_bytes(64));
      $key = $this->configAsString('cipherKey');
    }
    return $key;
  }

  public function send(
    int|string $to,
    int|string $cc,
    int|string $bcc,
    string $subject,
    string $body,
    string $color = '',
    int $priority = 0
  ): array {
    $user = $this->getService(\Hubleto\Framework\AuthProvider::class)->getUser();
    $idUser = $user['id'] ?? 0;
    $fromEmail = $user['email'] ?? '';

    $mUser = $this->getModel(\Hubleto\App\Community\Auth\Models\User::class);
    $users = $mUser->record->get()->toArray();
    $usersByEmail = [];
    $emailsByUserId = [];
    foreach ($users as $user) {
      $usersByEmail[$user['email']] = $user['id'];
      $emailsByUserId[$user['id']] = $user['email'];
    }

    $mail = [];

    if (!empty($fromEmail)) {

      if (is_string($to)) {
        $toEmails = $this->parseEmailsFromString($to);
      } else {
        $toEmails = [ $emailsByUserId[$to] ];
      }

      if (is_string($cc)) {
        $ccEmails = $this->parseEmailsFromString($cc);
      } else {
        $ccEmails = [ $emailsByUserId[$cc] ];
      }

      if (is_string($bcc)) {
        $bccEmails = $this->parseEmailsFromString($bcc);
      } else {
        $bccEmails = [ $emailsByUserId[$bcc] ];
      }

      $mMail = $this->getModel(Models\Mail::class);
      $mIndex = $this->getModel(Models\Index::class);

      $mailData = [
        'priority' => $priority,
        'sent' => date('Y-m-d H:i:s'),
        'from' => $fromEmail,
        'to' => join(', ', $toEmails),
        'cc' => join(', ', $ccEmails),
        'subject' => $subject,
        'body' => $body,
        'color' => $color,
      ];

      $mail = $mMail->record->create($mailData)->toArray();
      $idMail = $mail['id'] ?? 0;

      if ($idMail > 0) {
        foreach ($toEmails as $email) {
          $idUserTo = $usersByEmail[$email] ?? 0;
          if ($idUserTo > 0) {
            $mIndex->record->create(['id_mail' => $idMail, 'id_from' => $idUser, 'id_to' => $idUserTo]);
          }
        }
        foreach ($ccEmails as $email) {
          $idUserCc = $usersByEmail[$email] ?? 0;
          if ($idUserCc > 0) {
            $mIndex->record->create(['id_mail' => $idMail, 'id_from' => $idUser, 'id_cc' => $idUserCc]);
          }
        }
        foreach ($bccEmails as $email) {
          $idUserBcc = $usersByEmail[$email] ?? 0;
          if ($idUserBcc > 0) {
            $mIndex->record->create(['id_mail' => $idMail, 'id_from' => $idUser, 'id_bcc' => $idUserBcc]);
          }
        }
      }
    }

    return $mail;
  }

}
