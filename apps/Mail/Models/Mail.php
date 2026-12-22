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

    $this->validateBeforeSending($mail);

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
      }

      return $sent;
    } catch (\Throwable $e) {
      // failed sending must be visible in the log, the e-mail itself stays unsent
      $this->logger()->error('Sending email #' . ($mail['id'] ?? 0) . ' to `' . ($mail['to'] ?? '') . '` failed: ' . $e->getMessage());
      throw new \Exception($this->translate('Mailer Error') . ': ' . $e->getMessage());
    }
  }

  /**
   * [Description for sendById]
   *
   * @param int $id
   * 
   * @return bool
   * 
   */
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
