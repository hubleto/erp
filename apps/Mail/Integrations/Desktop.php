<?php

namespace Hubleto\App\Community\Mail\Integrations;

use Hubleto\App\Community\Mail\Models;
use Hubleto\App\Community\Mail\Models\Account;
use Hubleto\App\Community\Mail\Models\Mail;
use Hubleto\App\Community\Mail\Services\Counter;

/**
 * Integration of the Mail app with the Desktop app: items of the app menu, the second sidebar and the badge number in the sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Mail app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;
  }

  /**
   * Returns items of the app menu. Called by the Desktop app only when the app is activated.
   *
   * @return array<int, array{url: string, title: string, icon: string}>
   */
  public function getAppMenuItems(): array
  {
    return [
      ['url' => 'mail', 'title' => $this->app->translate('Mail'), 'icon' => 'fas fa-envelope'],
      ['url' => 'mail/templates', 'title' => $this->app->translate('Templates'), 'icon' => 'fas fa-box-archive'],
      // ['url' => 'mail/drafts', 'title' => $this->app->translate('Drafts'), 'icon' => 'fas fa-box-archive'],
      ['url' => 'mail/accounts', 'title' => $this->app->translate('Accounts'), 'icon' => 'fas fa-box-archive'],
      ['url' => 'mail/scheduled', 'title' => $this->app->translate('Scheduled to send'), 'icon' => 'fas fa-clock'],
      ['url' => 'mail/sent', 'title' => $this->app->translate('Sent from Hubleto'), 'icon' => 'fas fa-paper-plane'],
    ];
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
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
        <div class="mb-2">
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
          <div class="badge badge-info text-xs p-1 block">' . $this->app->translate('Account is not used for receiving emails.') . '</div>
        ';
      } else if (count($account->MAILBOXES) == 0) {
        $accountsHtml .= '
          <div class="badge badge-info text-xs p-1 block">' . $this->app->translate('Account has no mailboxes.') . '</div>
        ';
      } else {
        foreach ($account->MAILBOXES as $mailbox) {
          $unreadEmailsCount = $mMail->record
            ->where('id_account', $account['id'])
            ->where('id_mailbox', $mailbox->id)
            ->whereNull('datetime_read')
            ->count()
          ;

          $accountsHtml .= '
            <a
              class="
                btn btn-small btn-list-item
                ' . ($mailbox->id == $activeIdMailbox ? "btn-primary" : "btn-transparent") . '
              "
              href="' . $this->env()->projectUrl . '/mail/' . $account['id'] . '/' . $mailbox->id . '"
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
      ' . $this->app->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $accountsHtml . '
        ' . $this->app->secondSidebarButton('mail/get', 'fas fa-download', 'Get emails') . '
        ' . $this->app->secondSidebarButton('mail/scheduled', 'fas fa-clock', 'Scheduled to send') . '
        ' . $this->app->secondSidebarButton('mail/templates', 'fas fa-file', 'Templates') . '
        ' . $this->app->secondSidebarButton('mail/accounts', 'fas fa-cog', 'Accounts') . '
      </div>

    ';
  }

  /**
   * Returns the number shown in the badge of the app in the sidebar. Called by the Desktop app.
   *
   * @return int
   */
  public function getSidebarBadgeNumber(): int
  {
    /** @var Counter */
    $counter = $this->getService(Counter::class);

    return
      $counter->allUnreadMails()
    ;
  }

}
