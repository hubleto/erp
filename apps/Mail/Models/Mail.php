<?php

namespace Hubleto\App\Community\Mail\Models;


use Hubleto\Framework\Db\Column\Integer;
use Hubleto\Framework\Db\Column\Text;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Db\Column\Color;
use Hubleto\Framework\Db\Column\DateTime;
use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Boolean;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mail extends \Hubleto\Erp\Model
{
  public string $table = 'mails';
  public string $recordManagerClass = RecordManagers\Mail::class;
  public ?string $lookupSqlValue = '{%TABLE%}.subject';
  // public string $lookupUrlDetail = 'mail/{%ID%}';

  public array $relations = [
    'ACCOUNT' => [ self::BELONGS_TO, Account::class, 'id_account', 'id' ],
    'MAILBOX' => [ self::BELONGS_TO, Mailbox::class, 'id_mailbox', 'id' ],
    'ATTACHMENTS' => [ self::HAS_MANY, Attachment::class, 'id_mail', 'id' ],
  ];

  /**
   * [Description for describeColumns]
   *
   * @return array
   * 
   */
  public function describeColumns(): array
  {
    $user = $this->getService(\Hubleto\Framework\AuthProvider::class)->getUser();
    return array_merge(parent::describeColumns(), [
      'mail_number' => (new Varchar($this, $this->translate('Mail Id')))->addIndex('INDEX `mail_number` (`mail_number`)'),
      'mail_id' => (new Varchar($this, $this->translate('Mail Number')))->addIndex('INDEX `mail_id` (`mail_id`)'),
      'id_account' => (new Lookup($this, $this->translate('Account'), Account::class))->setReadonly(),
      'id_mailbox' => (new Lookup($this, $this->translate('Mailbox'), Mailbox::class))->setReadonly(),
      'priority' => (new Integer($this, $this->translate('Priority')))->setRequired()->setDefaultValue(1),
      'datetime_created' => (new DateTime($this, $this->translate('Created')))->setRequired()->setReadonly()->setDefaultValue(date('Y-m-d H:i:s')),
      'datetime_scheduled_to_send' => (new DateTime($this, $this->translate('Scheduled to send'))),
      'datetime_sent' => (new DateTime($this, $this->translate('Sent')))->setReadonly()->setDefaultVisible(),
      'datetime_send_failed' => (new DateTime($this, $this->translate('Sending failed')))->setReadonly(),
      'send_error' => (new Text($this, $this->translate('Sending error')))->setReadonly(),
      'send_attempts' => (new Integer($this, $this->translate('Failed sending attempts')))->setReadonly(),
      'datetime_read' => (new DateTime($this, $this->translate('Read'))),
      'subject' => (new Varchar($this, $this->translate('Subject')))->setRequired()->setCssClass('font-bold')->setDefaultVisible(),
      'from' => (new Varchar($this, $this->translate('From')))->setReadonly()->setDefaultValue($user['email'] ?? '')->setDefaultVisible(),
      'to' => (new Varchar($this, $this->translate('To')))->setDefaultVisible(),
      'cc' => (new Varchar($this, $this->translate('Cc')))->setDefaultVisible(),
      'bcc' => (new Varchar($this, $this->translate('Bcc'))),
      'reply_to' => (new Varchar($this, $this->translate('Reply to')))->setReadonly()->setDefaultValue($user['email'] ?? ''),
      'in_reply_to' => (new Varchar($this, $this->translate('Discussion UID')))->setReadonly(),
      'body_text' => (new Text($this, $this->translate('Body (Text)'))),
      'body_html' => (new Text($this, $this->translate('Body (HTML)')))->setReactComponent('InputWysiwyg'),
      'color' => (new Color($this, $this->translate('Color')))->setIcon(self::COLUMN_COLOR_DEFAULT_ICON),
      'is_draft' => (new Boolean($this, $this->translate('Draft')))->setDefaultValue(true),
      'is_template' => (new Boolean($this, $this->translate('Template'))),
    ]);
  }

  /**
   * [Description for describeTable]
   *
   * @return \Hubleto\Framework\Description\Table
   * 
   */
  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $mailboxName = $this->router()->urlParamAsString('mailboxName');
    $description = parent::describeTable();

    $description->ui['title'] = '';
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);

    $description->permissions['canDelete'] = false;
    $description->permissions['canUpdate'] = false;

    $description->ui['orderBy'] = [
      // 'field' => [ 'datetime_read', 'datetime_sent' ],
      // 'direction' => [ 'asc', 'desc' ]
      'field' => 'datetime_sent',
      'direction' => 'desc',
    ];

    return $description;
  }

  /**
   * [Description for describeForm]
   *
   * @return \Hubleto\Framework\Description\Form
   * 
   */
  public function describeForm(): \Hubleto\Framework\Description\Form
  {
    $description = parent::describeForm();

    $description->permissions['canDelete'] = false;
    $description->permissions['canUpdate'] = false;
    $description->ui['addButtonText'] = $this->translate('Save draft');
    $description->ui['saveButtonText'] = $this->translate('Save draft');

    return $description;
  }

  /**
   * [Description for getRelationsIncludedInLoadTableData]
   *
   * @return array|null
   * 
   */
  public function getRelationsIncludedInLoadTableData(): array|null
  {
    return ['ATTACHMENTS'];
  }

  /**
   * [Description for getMaxReadLevelForLoadTableData]
   *
   * @return int
   * 
   */
  public function getMaxReadLevelForLoadTableData(): int
  {
    return 1;
  }

  /**
   * [Description for validateBeforeSending]
   *
   * @param array $mail
   * 
   * @return void
   * 
   */
  public function validateBeforeSending(array $mail): void
  {
    if (!class_exists(PHPMailer::class)) {
      throw new \Exception('PHPMailer is required to send emails. Run `composer require phpmailer/phpmailer` to install it.');
    }

    if ((int) $mail['id'] <= 0) throw new \Exception($this->translate('Email ID is missing.'));
    if (!empty($mail['datetime_sent'])) throw new \Exception($this->translate('Email has already been sent.'));
    if (!empty($mail['datetime_scheduled_to_send']) && $mail['datetime_scheduled_to_send'] > date('Y-m-d H:i:s')) throw new \Exception($this->translate('Email is scheduled to be sent later.'));
    if (empty($mail['subject'])) throw new \Exception($this->translate('Email has no subject.'));
    if (empty($mail['ACCOUNT'])) throw new \Exception($this->translate('No SMTP email account configured.'));
    if (
      empty($mail['ACCOUNT']['smtp_host'])
      || empty($mail['ACCOUNT']['smtp_port'])
      || empty($mail['ACCOUNT']['smtp_encryption'])
      || empty($mail['ACCOUNT']['smtp_username'])
      || empty($mail['ACCOUNT']['smtp_password'])
    ) {
      throw new \Exception($this->translate('Email\'s account SMTP is not properly configured.'));
    }
    if (empty($mail['ACCOUNT']['sender_email'])) {
      throw new \Exception($this->translate('Email\'s account sender is not properly configured.'));
    }

    foreach (explode(',', $mail['to']) as $tmpTo) {
      if (!filter_var(trim($tmpTo), FILTER_VALIDATE_EMAIL)) throw new \Exception($this->translate('Recipient contains invalid email address.'));
    }
  }

  /**
   * [Description for send]
   *
   * @param array $mail
   * 
   * @return bool
   * 
   */
  public function send(array $mail): bool
  {

    try {
      $this->validateBeforeSending($mail);
    } catch (\Throwable $e) {
      $this->recordSendFailure($mail, $e->getMessage());
      throw $e;
    }

    // test mode of outgoing e-mails (configuration mailTestMode, see \Hubleto\Erp\MailTestMode)
    $testMode = \Hubleto\Erp\MailTestMode::fromConfig($this->config())
      ->forRecipients((string) $mail['to'], (string) ($mail['cc'] ?? ''), (string) ($mail['bcc'] ?? ''));
    if ($testMode->isLog()) {
      $this->logger()->warning(
        'Email #' . (int) $mail['id'] . ' was not sent (mailTestMode = log): '
          . $testMode->describe((string) $mail['to'], (string) $mail['subject'], (string) ($mail['cc'] ?? ''), (string) ($mail['bcc'] ?? '')),
        [],
        \Hubleto\Erp\MailTestMode::LOGGER_NAME
      );
      $this->record->where('id', $mail['id'])->update(['datetime_sent' => date('Y-m-d H:i:s')]);
      $this->clearSendFailure((int) $mail['id']);
      return true;
    }

    $mailer = new PHPMailer(true);
    try {
      /** @var Account */
      $mAccount = $this->getModel(Account::class);
      $password = $mAccount->decryptPassword($mail['ACCOUNT']['smtp_password']);

      $mailer->isSMTP();
      $mailer->SMTPAuth = true;
      $mailer->CharSet = "UTF-8";
      $mailer->Host = $mail['ACCOUNT']['smtp_host'];
      $mailer->Port = $mail['ACCOUNT']['smtp_port'];
      $mailer->SMTPSecure = $mail['ACCOUNT']['smtp_encryption'];
      $mailer->Username = $mail['ACCOUNT']['smtp_username'];
      $mailer->Password = $password;
      $mailer->AuthType = 'LOGIN';

      $mailer->setFrom(
        $mail['ACCOUNT']['sender_email'],
        $mail['ACCOUNT']['sender_name'] ?? ''
      );

      if ($testMode->isRedirect()) {
        // only the test recipient gets the e-mail, the original recipients are listed in its body
        $mailer->addAddress($testMode->recipient);
      } else {
        $recipients = explode(",", $mail['to']);
        foreach ($recipients as $recipient) {
          $mailer->addAddress(trim($recipient));
        }

        if (!empty($mail['cc'])) {
          $mailer->addCC($mail['cc']);
        }

        if (!empty($mail['bcc'])) {
          $mailer->addBCC($mail['bcc']);
        }
      }

      if (!empty($mail['reply_to'])) {
        $mailer->addReplyTo($mail['reply_to']);
      }

      if (is_array($mail['ATTACHMENTS'])) {
        foreach ($mail['ATTACHMENTS'] as $attachment) {
          if (empty($attachment['file'])) continue;
          $mailer->addAttachment(
            $this->env()->uploadFolder . '/' . $attachment['file'],
            $attachment['name']
          );
        }
      }

      $mailer->isHTML(true);
      $mailer->Subject = $mail['subject'];
      $mailer->Body = $mail['body_html'];

      if ($testMode->isRedirect()) {
        $mailer->Subject = $testMode->getSubject((string) $mail['subject']);
        $mailer->Body = $testMode->getBanner((string) $mail['to'], (string) ($mail['cc'] ?? ''), (string) ($mail['bcc'] ?? '')) . $mail['body_html'];
        $this->logger()->warning(
          'Email #' . (int) $mail['id'] . ' redirected to `' . $testMode->recipient . '` (mailTestMode = redirect): '
            . $testMode->describe((string) $mail['to'], (string) $mail['subject'], (string) ($mail['cc'] ?? ''), (string) ($mail['bcc'] ?? '')),
          [],
          \Hubleto\Erp\MailTestMode::LOGGER_NAME
        );
      }

      // NOT-33: text part of the e-mail (an e-mail with HTML only is more likely spam);
      // the stored text version is used when it is filled in
      $bodyText = trim((string) ($mail['body_text'] ?? ''));
      if ($bodyText !== '' && $testMode->isRedirect()) {
        $bodyText = \Hubleto\Erp\HtmlToText::convert($testMode->getBanner((string) $mail['to'], (string) ($mail['cc'] ?? ''), (string) ($mail['bcc'] ?? ''))) . "\n\n" . $bodyText;
      }
      $mailer->AltBody = $bodyText !== '' ? $bodyText : \Hubleto\Erp\HtmlToText::convert((string) $mailer->Body);

      $this->logger()->info('Sending email to `' . $mail['to'] . '` from `' . $mail['ACCOUNT']['smtp_username'] . '`');
      // $this->logger()->debug($mail['ACCOUNT']['smtp_username'] . '@' . $mail['ACCOUNT']['smtp_host'] . ':' . $mail['ACCOUNT']['smtp_port']);
      // $this->logger()->debug($password);

      $sent = $mailer->send();

      if ($sent) {
        $this->record
          ->where('id', $mail['id'])
          ->update([
            'datetime_sent' => date('Y-m-d H:i:s'),
          ])
        ;
        $this->clearSendFailure((int) $mail['id']);
      } else {
        $this->recordSendFailure($mail, (string) $mailer->ErrorInfo);
      }

      return $sent;
    } catch (\Throwable $e) {
      // failed sending must be visible in the log and in Mail > Failed to send, the e-mail itself stays unsent
      $this->logger()->error('Sending email #' . ($mail['id'] ?? 0) . ' to `' . ($mail['to'] ?? '') . '` failed: ' . $e->getMessage());
      $this->recordSendFailure($mail, $e->getMessage());
      throw new \Exception($this->translate('Mailer Error') . ': ' . $e->getMessage());
    }
  }

  /**
   * Stores the time and the error of a failed sending, so that the e-mail is listed
   * in Mail > Failed to send. Not for e-mails already sent or scheduled to be sent later.
   */
  public function recordSendFailure(array $mail, string $error): void
  {
    $idMail = (int) ($mail['id'] ?? 0);
    if ($idMail <= 0 || !empty($mail['datetime_sent'])) return;
    if (!empty($mail['datetime_scheduled_to_send']) && $mail['datetime_scheduled_to_send'] > date('Y-m-d H:i:s')) return;

    $error = trim($error);
    try {
      $this->record->where('id', $idMail)->update([
        'datetime_send_failed' => date('Y-m-d H:i:s'),
        'send_error' => mb_substr($error === '' ? 'Unknown error' : $error, 0, 2000),
      ]);
      // counted separately: the column may not exist yet (migration Mail_0004)
      try {
        $this->record->where('id', $idMail)->increment('send_attempts');
        $attempts = (int) $this->record->where('id', $idMail)->value('send_attempts');
        // the cron SendMails does not try the e-mail any more: other apps can react
        // (e.g. notify the internal users), the event is fired once per e-mail (F-083)
        if ($attempts == $this->getMaxSendAttempts()) {
          $this->eventManager()->fire('onMailSendGaveUp', [$this, $mail, $error]);
        }
      } catch (\Throwable $e) {
        //
      }
    } catch (\Throwable $e) {
      // e.g. the migration Mail_0003 is not installed yet; the original error must not be hidden
      $this->logger()->error('Failed sending of email #' . $idMail . ' could not be recorded: ' . $e->getMessage());
    }
  }

  public function clearSendFailure(int $idMail): void
  {
    try {
      $this->record->where('id', $idMail)->whereNotNull('datetime_send_failed')->update([
        'datetime_send_failed' => null,
        'send_error' => null,
      ]);
      $this->record->where('id', $idMail)->where('send_attempts', '>', 0)->update(['send_attempts' => 0]);
    } catch (\Throwable $e) {
      // the migration Mail_0003 is not installed yet
    }
  }

  /**
   * Sends again the e-mails whose sending failed (Mail > Failed to send).
   *
   * @return array{sent: int, failed: int, log: array<int, string>}
   */
  public function resendFailed(int $maxMailsToSend = 10): array
  {
    $result = ['sent' => 0, 'failed' => 0, 'log' => []];

    $mails = $this->record
      ->whereNull('datetime_sent')
      ->whereNotNull('datetime_send_failed')
      ->with('ACCOUNT')
      ->with('MAILBOX')
      ->with('ATTACHMENTS')
      ->orderBy('id')
      ->limit($maxMailsToSend)
      ->get()
    ;

    foreach ($mails as $mail) {
      $mail = $mail->toArray();
      $label = '#' . $mail['id'] . ' ' . $mail['subject'] . ' -> ' . $mail['to'];

      // sending by hand starts the counting of the attempts of the cron SendMails again (F-074)
      try {
        $this->record->where('id', $mail['id'])->update(['send_attempts' => 0]);
      } catch (\Throwable $e) {
        //
      }
      try {
        if ($this->send($mail)) {
          $result['sent']++;
          $result['log'][] = $label . ': OK';
        } else {
          $result['failed']++;
          $result['log'][] = $label . ': ' . $this->translate('Mailer Error');
        }
      } catch (\Throwable $e) {
        $result['failed']++;
        $result['log'][] = $label . ': ' . $e->getMessage();
      }
    }

    return $result;
  }

  /**
   * [Description for sendById]
   *
   * @param int $id
   * 
   * @return bool
   * 
   */
  /**
   * Number of failed attempts after which the cron SendMails does not send the e-mail any more
   * (F-074). Configuration apps/<Mail>/maxSendAttempts, default 3.
   */
  public function getMaxSendAttempts(): int
  {
    $mailApp = $this->appManager()->getApp(\Hubleto\App\Community\Mail\Loader::class);
    $max = $mailApp ? $mailApp->configAsInteger('maxSendAttempts') : 0;
    return $max > 0 ? $max : 3;
  }

  /**
   * Sends an unsent e-mail by hand (button Send now / Send again in the detail of the e-mail).
   * The counting of the failed attempts of the cron starts again (F-083).
   *
   * @return array{status: string, message: string}
   */
  public function sendByHand(int $id): array
  {
    $mail = $this->record->where('mails.id', $id)->first()?->toArray();
    if (empty($mail)) return ['status' => 'error', 'message' => $this->translate('The email was not found.')];
    if (!empty($mail['datetime_sent'])) return ['status' => 'error', 'message' => $this->translate('The email was already sent.')];
    if (!empty($mail['id_mailbox']) || !empty($mail['is_template'])) {
      return ['status' => 'error', 'message' => $this->translate('Only outgoing emails can be sent.')];
    }

    try {
      $this->record->where('id', $id)->update(['send_attempts' => 0]);
    } catch (\Throwable $e) {
      //
    }

    try {
      if ($this->sendById($id)) return ['status' => 'success', 'message' => $this->translate('The email was sent.')];
      $error = (string) $this->record->where('id', $id)->value('send_error');
      return ['status' => 'error', 'message' => $this->translate('Sending failed') . ($error !== '' ? ': ' . $error : '.')];
    } catch (\Throwable $e) {
      return ['status' => 'error', 'message' => $this->translate('Sending failed') . ': ' . $e->getMessage()];
    }
  }

  public function sendById(int $id): bool
  {
    $mail = $this->record
      ->where('mails.id', $id)
      ->with('ACCOUNT')
      ->with('MAILBOX')
      ->with('ATTACHMENTS')
      ->first()?->toArray()
    ;
    return $this->send($mail);
  }

  /**
   * An e-mail with only the HTML body gets also the text version (NOT-33): mail clients
   * show it when they do not display HTML and spam filters score HTML-only e-mails worse.
   *
   * @param array<string, mixed> $record
   * @return array<string, mixed>
   */
  public function onBeforeCreate(array $record): array
  {
    $record = parent::onBeforeCreate($record);
    $bodyHtml = trim((string) ($record['body_html'] ?? ''));
    if ($bodyHtml !== '' && trim((string) ($record['body_text'] ?? '')) === '') {
      $record['body_text'] = \Hubleto\Erp\HtmlToText::convert($bodyHtml);
    }
    return $record;
  }

  public function create(array $mailData, array $attachments = []): int
  {
    /** @var Attachment */
    $mAttachment = $this->getModel(Attachment::class);

    $mailData['datetime_created'] = date('Y-m-d H:i:s');

    $mail = $this->record->recordCreate($mailData);
    $idMail = (int) $mail['id'];

    if ($idMail <= 0) throw new \Exception($this->translate('Failed to create the email.'));

    foreach ($attachments as $attachment) {
      $mAttachment->record->recordCreate([
        'id_mail' => $idMail,
        'name' => $attachment['name'],
        'file' => $attachment['file'],
      ]);
    }

    return $idMail;
  }

  /**
   * [Description for createAndSend]
   *
   * @param array $mailData
   * @param array $attachments
   * 
   * @return int
   * 
   */
  public function createAndSend(array $mailData, array $attachments = []): int
  {
    $idMail = $this->create($mailData, $attachments);
    $sendResult = $this->sendById($idMail);

    if ($sendResult) return $idMail;
    else return 0;
  }

}
