<?php

namespace Hubleto\App\Community\EmailMarketing\Models;

use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\DateTime;
use Hubleto\Framework\Db\Column\Varchar;
use Hubleto\Framework\Db\Column\Json;
use Hubleto\Framework\Db\Column\Integer;
use Hubleto\Framework\Db\Column\Virtual;

class CampaignSchedule extends \Hubleto\Erp\Model
{
  public string $table = 'email_marketing_campaigns_schedule';
  public string $recordManagerClass = RecordManagers\CampaignSchedule::class;

  public array $relations = [
    'CAMPAIGN' => [ self::BELONGS_TO, Campaign::class, 'id_campaign', 'id' ],
    'EMAIL' => [ self::BELONGS_TO, Email::class, 'id_email', 'id' ],
    'RECIPIENTS' => [ self::HAS_MANY, CampaignScheduleRecipient::class, 'id_campaign_schedule', 'id' ],
  ];

  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      'id_campaign' => (new Lookup($this, $this->translate('Campaign'), Campaign::class))->setReadonly()->setRequired(),
      'day' => (new Integer($this, $this->translate('Day')))->setDefaultVisible(),
      'id_email' => (new Lookup($this, $this->translate('Email'), Email::class))->setDefaultVisible(),

      // Counts and the type of the campaign shown in the list of schedules (TableCampaignsSchedules).
      // Loading the recipients (relations) only to count them made the payload huge for large campaigns.
      'virt_campaign_type' => (new Virtual($this, $this->translate('Type of campaign')))
        ->setProperty('sql', "
          select `c`.`type` from `email_marketing_campaigns` `c`
          where `c`.`id` = `email_marketing_campaigns_schedule`.`id_campaign`
        "),
      'virt_recipients_count' => (new Virtual($this, $this->translate('Number of recipients')))
        ->setProperty('sql', "
          select count(*) from `email_marketing_campaigns_schedule_recipients` `sr`
          where `sr`.`id_campaign_schedule` = `email_marketing_campaigns_schedule`.`id`
        "),
      'virt_campaign_recipients_count' => (new Virtual($this, $this->translate('Number of recipients in campaign')))
        ->setProperty('sql', "
          select count(*) from `email_marketing_recipients` `r`
          where `r`.`id_campaign` = `email_marketing_campaigns_schedule`.`id_campaign`
        "),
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
    $description = parent::describeTable();

    $description->ui['title'] = '';
    $description->ui['addButtonText'] = $this->translate('Add email');
    $description->setOrderBy('day', 'asc');
    $description->show(['header']);
    $description->hide(['footer']);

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
    // recipients are only counted (virt_recipients_count, virt_campaign_recipients_count)
    return ['EMAIL', 'EMAIL.SENDER_ACCOUNT'];
  }

  /**
   * [Description for getMaxReadLevelForLoadTableData]
   *
   * @return int
   *
   */
  public function getMaxReadLevelForLoadTableData(): int
  {
    // SENDER_ACCOUNT (level 2) is loaded without its relations
    return 2;
  }

  /**
   * [Description for getRelationsIncludedInLoadFormData]
   *
   * @return array|null
   * 
   */
  public function getRelationsIncludedInLoadFormData(): array|null
  {
    // the form shows the email (FormCampaignSchedule), the campaign is given by FormCampaign
    return ['EMAIL', 'EMAIL.SENDER_ACCOUNT'];
  }

  /**
   * [Description for getMaxReadLevelForLoadFormData]
   *
   * @return int
   * 
   */
  public function getMaxReadLevelForLoadFormData(): int
  {
    return 2;
  }


  /**
   * [Description for onAfterCreate]
   *
   * @param array $savedRecord
   * 
   * @return array
   * 
   */
  public function onAfterCreate(array $savedRecord): array
  {

    $idCampaign = $savedRecord['id_campaign'] ?? 0;

    /** @var Campaign */
    $mCampaign = $this->getModel(Campaign::class);

    /** @var Email */
    $mEmail = $this->getModel(Email::class);

    if ($idCampaign > 0) {
      $campaign = $mCampaign->record->where('id', $idCampaign)->first();
      $email = $mEmail->record->recordCreate([
        'title' => $campaign->title,
        'mail_subject' => $campaign->title,
        'mail_body' => $campaign->mail_body_template,
      ]);

      $idEmail = $email['id'] ?? 0;

      $this->record->where('id', $savedRecord['id'] ?? 0)->update([
        'id_email' => $idEmail
      ]);
    }

    return parent::onAfterCreate($savedRecord);
  }
  
}
