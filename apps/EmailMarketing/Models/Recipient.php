<?php

namespace Hubleto\App\Community\EmailMarketing\Models;

use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Text;
use Hubleto\Framework\Db\Column\Integer;
use Hubleto\Framework\Db\Column\Date;
use Hubleto\Framework\Db\Column\Virtual;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Db\Column\Json;
use Hubleto\App\Community\Contacts\Models\Contact;
use Hubleto\App\Community\Contacts\Models\Value;
use Hubleto\App\Community\Mail\Models\Mail;

class Recipient extends \Hubleto\Erp\Model
{
  public string $table = 'email_marketing_recipients';
  public string $recordManagerClass = RecordManagers\Recipient::class;
  public ?string $lookupSqlValue = '{%TABLE%}.email';

  public array $relations = [
    'CAMPAIGN' => [ self::BELONGS_TO, Campaign::class, 'id_campaign', 'id' ],
    'EMAIL' => [ self::BELONGS_TO, Email::class, 'id_email', 'id' ],
    'CONTACT' => [ self::BELONGS_TO, Contact::class, 'id_contact', 'id' ],
    'MAIL' => [ self::BELONGS_TO, Mail::class, 'id_mail', 'id' ],
    'STATUS' => [ self::BELONGS_TO, RecipientStatus::class, 'email', 'email' ],

    'CLICKS' => [ self::HAS_MANY, EmailClick::class, 'id_recipient', 'id'  ],
  ];

  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'id_campaign' => (new Lookup($this, $this->translate('Campaign'), Campaign::class))->setReadonly(),
      'id_email' => (new Lookup($this, $this->translate('Email'), Email::class))->setReadonly(),
      'id_contact' => (new Lookup($this, $this->translate('Contact'), Contact::class))->setIcon(self::COLUMN_CONTACT_DEFAULT_ICON),
      'email' => (new Varchar($this, $this->translate('Email')))->setDefaultVisible(),
      // 'first_name' => (new Varchar($this, $this->translate('First name')))->setDefaultVisible(),
      // 'last_name' => (new Varchar($this, $this->translate('Last name')))->setDefaultVisible(),
      // 'salutation' => (new Varchar($this, $this->translate('Salutation')))->setDefaultVisible(),
      'variables' => (new Json($this, $this->translate('Variables')))->setDefaultVisible()->setReactComponent('InputJsonKeyValue'),
      'date_added' => (new Date($this, $this->translate('Added')))->setDefaultVisible()->setDefaultValue(date('Y-m-d')),
      'notes' => (new Text($this, $this->translate('Notes'))),
      'id_mail' => (new Lookup($this, $this->translate('Reference to mail sent'), Mail::class))->setReadonly(),
      'virt_utm_source' => (new Virtual($this, $this->translate('UTM: source')))
        ->setProperty('sql', "SELECT `e`.`utm_source` FROM `email_marketing_emails` `e` WHERE `e`.`id` = `email_marketing_recipients`.`id_email`"),
      'virt_utm_campaign' => (new Virtual($this, $this->translate('UTM: campaign')))
        ->setProperty('sql', "SELECT `e`.`utm_campaign` FROM `email_marketing_emails` `e` WHERE `e`.`id` = `email_marketing_recipients`.`id_email`"),
      'virt_utm_term' => (new Virtual($this, $this->translate('UTM: term')))
        ->setProperty('sql', "SELECT `e`.`utm_term` FROM `email_marketing_emails` `e` WHERE `e`.`id` = `email_marketing_recipients`.`id_email`"),
      'virt_status' => (new Virtual($this, $this->translate('Status')))
        ->setProperty('sql',"
          SELECT
            concat(if(`is_unsubscribed`, 'unsubscribed', ''), ',', if(`is_invalid`, 'invalid', '')) 
          FROM `email_marketing_recipient_statuses` `crs`
          WHERE `crs`.`email` in (`email_marketing_recipients`.`email`)
        "),
    ]);
  }

  public function describeTable(): \Hubleto\Framework\Description\Table
  {
    $filters = $this->router()->urlParamAsArray("filters");
    $configuration = $this->router()->urlParamAsString("configuration");

    $description = parent::describeTable();
    $description->ui['addButtonText'] = $this->translate('Add recipient');
    $description->show(['header', 'fulltextSearch', 'columnSearch', 'moreActionsButton']);
    $description->hide(['footer']);

    if (isset($filters['fGroupBy'])) {
      $description->setPermissions(false, false, false, false);

      $fGroupBy = (array) $filters['fGroupBy'];

      $showOnlyColumns = [];
      if (in_array('virt_utm_source', $fGroupBy)) $showOnlyColumns[] = 'virt_utm_source';
      if (in_array('virt_utm_campaign', $fGroupBy)) $showOnlyColumns[] = 'virt_utm_campaign';
      if (in_array('virt_utm_term', $fGroupBy)) $showOnlyColumns[] = 'virt_utm_term';
      if (in_array('virt_status', $fGroupBy)) $showOnlyColumns[] = 'virt_status';
      if (in_array('email', $fGroupBy)) $showOnlyColumns[] = 'email';

      $description->showOnlyColumns($showOnlyColumns);

      $description->addColumn(
        'count',
        (new Integer($this, $this->translate('Count')))
      );

      $description->addColumn(
        'clicks_count',
        (new Integer($this, $this->translate('Clicks')))
      );

      $description->addColumn(
        'clicks_summary',
        (new Text($this, $this->translate('Click summary')))->setTableCssClass('whitespace-pre bg-yellow-50')
      );

      $description->addColumn(
        'bot_score',
        (new Integer($this, $this->translate('Bot score')))
      );

      $description->ui['orderBy'] = [
        'field' => [ 'clicks_count', 'bot_score' ],
        'direction' => [ 'desc', 'asc' ]
      ];

    }

    if ($configuration != "briefOverview") {
      $description->addFilter('fGroupBy', [
        'title' => $this->translate('Group by'),
        'type' => 'multipleSelectButtons',
        'options' => [
          'id_email' => $this->translate('Email'),
          'virt_utm_source' => $this->translate('UTM: source'),
          'virt_utm_campaign' => $this->translate('UTM: campaign'),
          'virt_utm_term' => $this->translate('UTM: term'),
          'virt_status' => $this->translate('Status'),
          'email' => $this->translate('Email'),
        ]
      ]);
    }

    return $description;
  }

  // public function getRelationsIncludedInLoadTableData(): array|null
  // {
  //   // TableRecipients shows the email by its lookup (_LOOKUP[id_email]), loading the email
  //   // (incl. its body) for each recipient made the payload large
  //   return [];
  // }

  // public function getMaxReadLevelForLoadTableData(): int
  // {
  //   return 1;
  // }


  public function onBeforeCreate(array $record): array
  {
    return parent::onBeforeCreate($this->fillEmailFromContact($record));
  }

  public function onBeforeUpdate(array $record): array
  {
    // A partial update does not contain the email, so it must not be replaced.
    if (array_key_exists('email', $record)) $record = $this->fillEmailFromContact($record);
    return parent::onBeforeUpdate($record);
  }

  /**
   * Uses the first email address of the selected contact when the recipient has no email.
   * Recipients without an email are skipped when the campaign is sent.
   */
  private function fillEmailFromContact(array $record): array
  {
    $idContact = (int) ($record['id_contact'] ?? 0);
    if ($idContact <= 0 || !empty($record['email'])) return $record;

    /** @var Value */
    $mValue = $this->getModel(Value::class);
    $contactEmail = $mValue->record
      ->where('id_contact', $idContact)
      ->where('type', 'email')
      ->orderBy('id')
      ->first();

    if ($contactEmail) $record['email'] = $contactEmail->value;

    return $record;
  }

  public function onBeforeDelete(int $id): int
  {
    // zmaz vsetky maily, ktore ma recipient naplanovane ku kampani

    /** @var CampaignScheduleRecipient */
    $mCampaignScheduleRecipient = $this->getModel(CampaignScheduleRecipient::class);

    /** @var Mail */
    $mMail = $this->getModel(Mail::class);

    $idMails = $mCampaignScheduleRecipient->record
      ->where('id_recipient', $id)
      ->pluck('id_mail');

    $mCampaignScheduleRecipient->record->where('id_recipient', $id)->delete();
    $mMail->record->whereIn('id', $idMails)->delete();

    return parent::onBeforeDelete($id);;
  }

}
