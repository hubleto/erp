<?php

namespace Hubleto\App\Community\EmailMarketing;

use Hubleto\App\Community\Mail\Models\Mail;
use Hubleto\Erp\Core;
use Hubleto\Framework\Core as FrameworkCore;
use Hubleto\Framework\Services\Env;

class Lib extends Core
{

  /**
   * [Description for getMailPreview]
   *
   * @param int $idCampaign
   * @param array $email
   * @param array $recipient
   * 
   * @return string
   * 
   */
  public static function getMailPreview(int $idCampaign, array $email, array $recipient): string
  {

    $bodyHtml = Lib::addUtmVariablesToEmailLinks(
      (string) ($email['mail_body'] ?? ''),
      (string) ($email['utm_source'] ?? ''),
      (string) ($email['utm_campaign'] ?? ''),
      (string) ($email['utm_term'] ?? ''),
      (string) ($email['utm_content'] ?? ''),
    );

    $emailVariables = [
      'RECIPIENT:salutation' => $recipient['salutation'] ?? '',
      'RECIPIENT:first_name' => $recipient['first_name'] ?? '',
      'RECIPIENT:last_name' => $recipient['last_name'] ?? '',
    ];

    if (isset($recipient['variables']) && is_string($recipient['variables'])) {
      $recipientVariables = @json_decode($recipient['variables'], true);
      if (is_array($recipientVariables)) {
        $emailVariables = array_merge($emailVariables, $recipientVariables);
      }
    } else {
      $recipientVariables = [];
    }

    $bodyHtml = Lib::replaceVariables($bodyHtml, $emailVariables);

    $bodyHtml = Lib::routeLinksThroughClickTracker(
      $email,
      $recipient,
      $bodyHtml,
    );

    $bodyHtml = str_replace('{{ botDetectorHiddenLink }}', self::getBotDetectorHiddenLink($idCampaign, $email, $recipient), $bodyHtml);
    $bodyHtml = str_replace('{{ unsubscribeHref }}', self::getUnsubscribeHref($idCampaign, $email, $recipient), $bodyHtml);
    $bodyHtml = str_replace('{{ viewInBrowserHref }}', self::getViewInBrowserHref($idCampaign, $email, $recipient), $bodyHtml);

    return $bodyHtml;
  }

  /**
   * [Description for getBotDetectorHiddenLink]
   *
   * @return string
   * 
   */
  public static function getBotDetectorHiddenLink(int $idCampaign, array $email, array $recipient): string
  {
    $clickTrackerUrl = self::getClickTrackerUrl();
    $botClickData = [
      'cmpid' => $idCampaign,
      'euid' => ($email['uid'] ?? ''),
      'rcid' => ($recipient['id'] ?? ''),
      'bot' => true,
    ];

    $botClickDataB64 = base64_encode(json_encode($botClickData));

    return '<a href="' . $clickTrackerUrl . '?c=' . $botClickDataB64 . '" style="font-size:1px">&nbsp;</a>';
  }

  /**
   * [Description for getUnsubscribeHref]
   *
   * @return string
   * 
   */
  public static function getUnsubscribeHref(int $idCampaign, array $email, array $recipient): string
  {
    $url = Core::getServiceStatic(Env::class)->projectUrl . '/email-marketing/unsubscribe';

    $urlData = [
      'cmpid' => $idCampaign,
      'euid' => ($email['uid'] ?? ''),
      'rcid' => ($recipient['id'] ?? '')
    ];
    return $url . '?c=' . base64_encode(json_encode($urlData));
  }

  /**
   * [Description for getUnsubscribeUrl]
   *
   * @return string
   * 
   */
  public static function getViewInBrowserHref(int $idCampaign, array $email, array $recipient): string
  {
    $url = Core::getServiceStatic(Env::class)->projectUrl . '/email-marketing/email-preview';

    $urlData = [
      'cmpid' => $idCampaign,
      'euid' => ($email['uid'] ?? ''),
      'rcid' => ($recipient['id'] ?? '')
    ];
    return $url . '?c=' . base64_encode(json_encode($urlData));
  }

  /**
   * [Description for replaceVariables]
   *
   * @param string $body
   * @param array $vars
   * 
   * @return string
   * 
   */
  public static function replaceVariables(string $body, array $vars): string
  {
    foreach ($vars as $vName => $vValue) {
      $body = str_replace('{{ ' . $vName . ' }}', $vValue, $body);
      $body = str_replace('{{' . $vName . '}}', $vValue, $body);
      $body = str_replace('{{ ' . $vName . '}}', $vValue, $body);
      $body = str_replace('{{' . $vName . ' }}', $vValue, $body);
    }

    return $body;
  }

  /**
   * [Description for addUtmVariablesToEmailLinks]
   *
   * @param string $body
   * @param string $utmSource
   * @param string $utmCampaign
   * @param string $utmTerm
   * @param string $utmContent
   * 
   * @return string
   * 
   */
  public static function addUtmVariablesToEmailLinks(
    string $body,
    string $utmSource,
    string $utmCampaign,
    string $utmTerm,
    string $utmContent
  ): string
  {
    $body = str_replace('{{ utmSource }}', urlencode($utmSource), $body);
    $body = str_replace('{{ utmCampaign }}', urlencode($utmCampaign), $body);
    $body = str_replace('{{ utmTerm }}', urlencode($utmTerm), $body);
    $body = str_replace('{{ utmContent }}', urlencode($utmContent), $body);

    return $body;
  }

  public static function getClickTrackerUrl(): string
  {
    return Core::getServiceStatic(Env::class)->projectUrl . '/email-marketing/click-tracker';
  }

  /**
   * [Description for routeLinksThroughClickTracker]
   *
   * @param array $email
   * @param array $contact
   * @param string $body
   * 
   * @return string
   * 
   */
  public static function routeLinksThroughClickTracker(array $email, array $recipient, string $body): string
  {
    $clickTrackerUrl = self::getClickTrackerUrl();

    $body = preg_replace_callback(
      '/(<a\s*)href="([^"]*)"/i',
      function($m) use ($clickTrackerUrl, $email, $recipient) {

        $reservedLinkPlaceholders = [
          '{{ unsubscribeHref }}',
          '{{ viewInBrowserHref }}',
        ];

        if (in_array($m[2], $reservedLinkPlaceholders)) {
          return $m[0];
        } else {
          $clickData = [
            'euid' => ($email['uid'] ?? ''),
            'rcid' => ($recipient['id'] ?? ''),
            'url' => $m[2],
          ];

          $clickDataB64 = base64_encode(json_encode($clickData));

          return $m[1] . 'href="' . $clickTrackerUrl . '?c=' . $clickDataB64 . '"';
        }
      },
      $body
    );

    $body = preg_replace_callback(
      '/(<a\s*)href=\'([^\']*)\'/i',
      function($m) use ($clickTrackerUrl, $email, $recipient) {
        return 
          $m[1] . 'href=\'' . $clickTrackerUrl
          . '?euid=' . ($email['uid'] ?? '')
          . '&rcid=' . ($recipient['id'] ?? '')
          . '&url=' . urlencode($m[2])
          . '\''
        ;
      },
      $body
    );

    return $body;
  }

  /**
   * [Description for scheduleMissingEmailsInCampaign]
   *
   * @param int $idCampaign
   *
   * @return int Number of emails scheduled to be sent.
   *
   */
  public static function scheduleMissingEmailsInCampaign(int $idCampaign, int $idEmail = 0): int
  {
    $scheduledEmails = 0;

    /** @var Models\Campaign */
    $mCampaign = FrameworkCore::getServiceStatic(Models\Campaign::class);

    /** @var Models\CampaignSchedule */
    $mCampaignSchedule = FrameworkCore::getServiceStatic(Models\CampaignSchedule::class);

    /** @var Models\Recipient */
    $mRecipient = FrameworkCore::getServiceStatic(Models\Recipient::class);

    /** @var Models\CampaignScheduleRecipient */
    $mCampaignScheduleRecipient = FrameworkCore::getServiceStatic(Models\CampaignScheduleRecipient::class);

    /** @var Mail */
    $mMail = FrameworkCore::getServiceStatic(Mail::class);

    $campaign = $mCampaign->record->where('id', $idCampaign)->first();
    if (!$campaign) return $scheduledEmails;

    $campaignSchedulesQuery = $mCampaignSchedule->record
      ->where('id_campaign', $idCampaign)
      ->with('EMAIL')
      ->with('EMAIL.SENDER_ACCOUNT');

    if ($idEmail > 0) {
      $campaignSchedulesQuery = $campaignSchedulesQuery->where('id_email', $idEmail);
    }

    $campaignSchedules = $campaignSchedulesQuery->get();

    $recipients = $mRecipient->record->with('STATUS')->where('id_campaign', $idCampaign)->get();

    foreach ($campaignSchedules as $campaignSchedule) {
      foreach ($recipients as $recipient) {
        if (!$campaignSchedule->EMAIL) continue;

        $day = $campaignSchedule->day;
        $email = $campaignSchedule->EMAIL;

        if (!$email->is_approved) return $scheduledEmails;
        if ($email->is_closed) return $scheduledEmails;

        $r = $mCampaignScheduleRecipient->record
          ->where('id_campaign_schedule', $campaignSchedule->id)
          ->where('id_recipient', $recipient->id)
          ->first();

        if (!$r) {

          $bodyHtml = Lib::getMailPreview(
            $idCampaign,
            $email->toArray(),
            $recipient->toArray(),
          );

          if (!filter_var($recipient->email, FILTER_VALIDATE_EMAIL)) continue;
          if ($recipient->STATUS?->is_unsubscribed ?? false) continue;
          if ($recipient->STATUS?->is_invalid ?? false) continue;
          if ($recipient->id_mail > 0) continue;

          $mailData = [
            'subject' => $email->mail_subject,
            'body_html' => $bodyHtml,
            'id_account' => $email->id_sender_account,
            'from' => $email->SENDER_ACCOUNT->sender_email ?? '',
            'to' => $recipient->email,
            'datetime_created' => date('Y-m-d H:i:s'),
            'datetime_scheduled_to_send' => date('Y-m-d H:i:s', strtotime($recipient->date_added) + $day*3600*24),
          ];

          $mail = $mMail->record->recordCreate($mailData);

          $mCampaignScheduleRecipient->record->insert([
            'id_campaign_schedule' => $campaignSchedule->id,
            'id_recipient' => $recipient->id,
            'id_mail' => $mail['id'],
          ]);

          $scheduledEmails++;
        }
      }
    }

    return $scheduledEmails;

  }

}