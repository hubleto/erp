<?php

namespace Hubleto\App\Community\EmailMarketing\Services;

use Hubleto\App\Community\Mail\Models\Mail;
use Hubleto\App\Community\EmailMarketing\Models;
use Hubleto\Erp\Core;

/**
 * Read-only reporting queries behind the Email marketing dashboard.
 *
 * HOW NUMBERS ARE COUNTED
 *
 *  - "Sent" is a row in the mails table with `datetime_sent` filled in, reached either
 *    directly (recipients.id_mail, used by Launch) or through a campaign step
 *    (campaigns_schedule_recipients.id_mail, used by nurturing campaigns).
 *  - Rates (click rate, unsubscribed, invalid) are cohort based: they look at the mails sent
 *    in the selected period and ask what happened to them. This keeps every rate at or below 100 %.
 *  - Activity (clicks per day, top links, "when people click") is event based: it counts clicks
 *    made in the selected period, whenever the mail was sent.
 *  - A "human click" is defined once, in humanClicksSql(): bot score at or below
 *    MAX_HUMAN_BOT_SCORE, and not part of a scanner burst (one recipient hitting several different
 *    links of one email within a few seconds, which is what mail security scanners do).
 *
 * SAFETY
 *
 *  - Table names are read from the models, never hard-coded.
 *  - Every value interpolated into SQL is either a cast integer, a date produced by PHP's
 *    date(), or a class constant. No request string ever reaches SQL.
 *  - The EmailMarketing models have owner/manager/shared_with disabled, so their lists show
 *    every record to anyone who can open the app. These queries match that. If you re-enable
 *    ownership on those models, route these queries through prepareReadQuery() instead.
 */
class Analytics extends Core
{

  /** Clicks with a bot score above this are treated as automated (see Controllers/ClickTracker.php). */
  public const MAX_HUMAN_BOT_SCORE = 0;

  /**
   * One recipient opening this many different links of one email within the window is a link scanner.
   * 0 disables the rule.
   *
   * This is the most expensive part of the page. Measured on 100k sent mails and 312k clicks (MariaDB 10.11):
   * a 30 day period takes about 3.5 s with the rule and 1.1 s without; all time takes 11 s and 3 s.
   * Installs with a few thousand clicks will not notice it. The query needs the database to know the real size
   * of the clicks table, so after a very large bulk import run ANALYZE TABLE on it; otherwise the optimizer can
   * pick a full scan per click and the page times out.
   */
  public const SCANNER_MIN_DISTINCT_LINKS = 3;
  public const SCANNER_WINDOW_SECONDS = 5;

  /** Selectable periods in days. 0 means all time. */
  public const PERIODS = [7, 30, 90, 365, 0];
  public const DEFAULT_PERIOD = 30;

  /** Below this many human clicks the "when people click" grid says there is not enough data. */
  public const MIN_CLICKS_FOR_HEATMAP = 20;

  public const EMAIL_ROWS = 10;
  public const LINK_ROWS = 8;
  public const MAX_MONTH_BUCKETS = 36;

  public const DAY_NAMES = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

  /** @var array<string, string> */
  private array $tables = [];

  /**
   * Builds everything the dashboard shows. Each section is isolated: if one query fails,
   * the error is logged and only that section is replaced by a notice.
   *
   * @param int $days Period in days (see PERIODS); anything else falls back to DEFAULT_PERIOD.
   * @param int $idCampaign Limit the report to one campaign, or 0 for everything.
   *
   * @return array
   */
  public function buildReport(int $days, int $idCampaign = 0): array
  {
    if (!in_array($days, self::PERIODS, true)) $days = self::DEFAULT_PERIOD;

    $now = date('Y-m-d H:i:s');
    $since = $days > 0 ? date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days')) : null;
    $granularity = ($days > 0 && $days <= 90) ? 'day' : 'month';

    $report = [
      'days' => $days,
      'since' => $since,
      'granularity' => $granularity,
      'generatedAt' => $now,
      'errors' => [],
    ];

    $campaignOptions = $this->section($report, 'campaigns', fn() => $this->getCampaignOptions(), []);

    $campaign = null;
    foreach ($campaignOptions as $option) {
      if ((int) $option['id'] === $idCampaign) $campaign = $option;
    }
    if ($campaign === null) $idCampaign = 0;

    $report['idCampaign'] = $idCampaign;
    $report['campaign'] = $campaign;
    $report['campaignOptions'] = $campaignOptions;

    $report['overview'] = $this->section($report, 'overview', fn() => $this->getOverview($since, $idCampaign, $now), null);
    $report['series'] = $this->section($report, 'series', fn() => $this->getSeries($since, $idCampaign, $granularity), null);
    $report['campaigns'] = $idCampaign > 0
      ? []
      : $this->section($report, 'campaignsTable', fn() => $this->getCampaignRows($since), [])
    ;
    $report['emails'] = $this->section($report, 'emails', fn() => $this->getEmailRows($since, $idCampaign), []);
    $report['steps'] = $idCampaign > 0
      ? $this->section($report, 'steps', fn() => $this->getStepRows($idCampaign), [])
      : []
    ;
    $report['links'] = $this->section($report, 'links', fn() => $this->getTopLinks($since, $idCampaign), []);
    $report['heatmap'] = $this->section($report, 'heatmap', fn() => $this->getHeatmap($since, $idCampaign), null);
    $report['quality'] = $this->section($report, 'quality', fn() => $this->getClickQuality($since, $idCampaign), null);

    return $report;
  }

  // ---------------------------------------------------------------------------------------------
  // Sections
  // ---------------------------------------------------------------------------------------------

  /**
   * @return array<int, array{id: int, title: string, type: int, is_closed: bool}>
   */
  public function getCampaignOptions(): array
  {
    $rows = $this->db()->fetchAll(
      "SELECT c.id, c.title, c.type, c.is_closed FROM {$this->t('campaign')} c ORDER BY IFNULL(c.is_closed, 0), c.title"
    );

    $options = [];
    foreach ($rows as $row) {
      $options[] = [
        'id' => (int) $row['id'],
        'title' => (string) ($row['title'] ?? ''),
        'type' => (int) ($row['type'] ?? 0),
        'typeName' => Models\Campaign::TYPE_ENUM_VALUES[(int) ($row['type'] ?? 0)] ?? '',
        'is_closed' => (bool) ($row['is_closed'] ?? false),
      ];
    }
    return $options;
  }

  /**
   * Headline numbers: sent, clicked, unsubscribed, invalid, and what is still waiting to be sent.
   */
  public function getOverview(?string $since, int $idCampaign, string $now): array
  {
    $row = $this->db()->fetchAll($this->cohortQuery($since, $idCampaign))[0] ?? [];
    $overview = $this->withRates($row);

    $queue = $this->db()->fetchAll("
      SELECT
        COUNT(*) AS queued,
        SUM(CASE WHEN d.datetime_scheduled <= '{$now}' THEN 1 ELSE 0 END) AS overdue,
        MIN(d.datetime_scheduled) AS oldest
      FROM ({$this->deliveriesSql(null, $idCampaign, false)}) d
    ")[0] ?? [];

    $overview['queued'] = (int) ($queue['queued'] ?? 0);
    $overview['overdue'] = (int) ($queue['overdue'] ?? 0);
    $overview['oldestQueued'] = $queue['oldest'] ?? null;

    return $overview;
  }

  /**
   * Mails sent and clicking recipients per day (or per month for long periods), gaps filled with zeros.
   */
  public function getSeries(?string $since, int $idCampaign, string $granularity): array
  {
    $format = $granularity === 'day' ? '%Y-%m-%d' : '%Y-%m';

    $sentRows = $this->db()->fetchAll("
      SELECT DATE_FORMAT(d.datetime_sent, '{$format}') AS bucket, COUNT(*) AS n
      FROM ({$this->deliveriesSql($since, $idCampaign)}) d
      GROUP BY bucket
    ");

    $clickRows = $this->db()->fetchAll("
      SELECT DATE_FORMAT(h.datetime_clicked, '{$format}') AS bucket, COUNT(DISTINCT CONCAT(h.id_email, ':', h.id_recipient)) AS n
      FROM ({$this->humanClicksSql($since)}) h
      {$this->clickScopeWhere($idCampaign)}
      GROUP BY bucket
    ");

    $sent = [];
    foreach ($sentRows as $row) $sent[$row['bucket']] = (int) $row['n'];
    $clicks = [];
    foreach ($clickRows as $row) $clicks[$row['bucket']] = (int) $row['n'];

    $keys = $this->bucketKeys($granularity, $since, array_merge(array_keys($sent), array_keys($clicks)));

    return [
      'granularity' => $granularity,
      'sent' => $this->bars($keys, $sent),
      'clicks' => $this->bars($keys, $clicks),
    ];
  }

  /**
   * One row per campaign that sent mail in the period.
   */
  public function getCampaignRows(?string $since): array
  {
    $rows = $this->db()->fetchAll(
      $this->cohortQuery($since, 0, 'd.id_campaign', 'd.id_campaign', '', 'ORDER BY sent DESC')
    );

    $ids = [];
    foreach ($rows as $row) if ($row['id_campaign'] !== null) $ids[] = (int) $row['id_campaign'];

    $meta = [];
    if ($ids) {
      $metaRows = $this->db()->fetchAll("
        SELECT
          c.id, c.title, c.type, c.is_closed,
          (SELECT COUNT(*) FROM {$this->t('recipient')} r WHERE r.id_campaign = c.id) AS recipients,
          (SELECT COUNT(*) FROM {$this->t('schedule')} cs WHERE cs.id_campaign = c.id) AS steps
        FROM {$this->t('campaign')} c
        WHERE c.id IN (" . implode(',', $ids) . ")
      ");
      foreach ($metaRows as $m) $meta[(int) $m['id']] = $m;
    }

    $result = [];
    foreach ($rows as $row) {
      $id = $row['id_campaign'] !== null ? (int) $row['id_campaign'] : 0;
      $m = $meta[$id] ?? null;
      $result[] = array_merge($this->withRates($row), [
        'id' => $id,
        'title' => $m['title'] ?? '',
        'typeName' => Models\Campaign::TYPE_ENUM_VALUES[(int) ($m['type'] ?? 0)] ?? '',
        'is_closed' => (bool) ($m['is_closed'] ?? false),
        'recipients' => (int) ($m['recipients'] ?? 0),
        'steps' => (int) ($m['steps'] ?? 0),
      ]);
    }
    return $result;
  }

  /**
   * The busiest emails of the period.
   */
  public function getEmailRows(?string $since, int $idCampaign): array
  {
    $limit = self::EMAIL_ROWS;
    $rows = $this->db()->fetchAll($this->cohortQuery(
      $since,
      $idCampaign,
      'd.id_email, MIN(d.id_campaign) AS id_campaign, MAX(d.datetime_sent) AS last_sent',
      'd.id_email',
      '',
      "ORDER BY sent DESC, d.id_email DESC LIMIT {$limit}"
    ));

    $ids = [];
    foreach ($rows as $row) $ids[] = (int) $row['id_email'];

    $meta = [];
    if ($ids) {
      $metaRows = $this->db()->fetchAll(
        "SELECT e.id, e.title, e.mail_subject FROM {$this->t('email')} e WHERE e.id IN (" . implode(',', $ids) . ")"
      );
      foreach ($metaRows as $m) $meta[(int) $m['id']] = $m;
    }

    $campaignTitles = [];
    foreach ($this->getCampaignOptions() as $option) $campaignTitles[$option['id']] = $option['title'];

    $result = [];
    foreach ($rows as $row) {
      $id = (int) $row['id_email'];
      $idRowCampaign = $row['id_campaign'] !== null ? (int) $row['id_campaign'] : 0;
      $result[] = array_merge($this->withRates($row), [
        'id' => $id,
        'title' => (string) ($meta[$id]['title'] ?? ''),
        'subject' => (string) ($meta[$id]['mail_subject'] ?? ''),
        'idCampaign' => $idRowCampaign,
        'campaignTitle' => $campaignTitles[$idRowCampaign] ?? '',
        'lastSent' => $row['last_sent'] ?? null,
      ]);
    }
    return $result;
  }

  /**
   * Step-by-step funnel of one campaign, over its whole life (a funnel cut by an arbitrary
   * start date would be misleading). Steps are the rows of the campaign's schedule.
   */
  public function getStepRows(int $idCampaign): array
  {
    $steps = $this->db()->fetchAll("
      SELECT cs.id, cs.day, cs.id_email, e.title, e.mail_subject
      FROM {$this->t('schedule')} cs
      LEFT JOIN {$this->t('email')} e ON e.id = cs.id_email
      WHERE cs.id_campaign = {$idCampaign}
      ORDER BY cs.day, cs.id
    ");
    if (!$steps) return [];

    $scheduledRows = $this->db()->fetchAll("
      SELECT csr.id_campaign_schedule AS id, COUNT(*) AS n
      FROM {$this->t('scheduleRecipient')} csr
      INNER JOIN {$this->t('schedule')} cs ON cs.id = csr.id_campaign_schedule
      WHERE cs.id_campaign = {$idCampaign}
      GROUP BY csr.id_campaign_schedule
    ");
    $scheduled = [];
    foreach ($scheduledRows as $row) $scheduled[(int) $row['id']] = (int) $row['n'];

    $cohortRows = $this->db()->fetchAll($this->cohortQuery(
      null,
      $idCampaign,
      'd.id_schedule',
      'd.id_schedule',
      'd.id_schedule > 0'
    ));
    $cohort = [];
    foreach ($cohortRows as $row) $cohort[(int) $row['id_schedule']] = $this->withRates($row);

    $result = [];
    $previousRate = null;
    foreach ($steps as $step) {
      $id = (int) $step['id'];
      $c = $cohort[$id] ?? $this->withRates([]);
      $scheduledCount = $scheduled[$id] ?? 0;

      $rate = $c['clickRate'];
      $result[] = array_merge($c, [
        'id' => $id,
        'day' => (int) $step['day'],
        'idEmail' => (int) $step['id_email'],
        'title' => (string) ($step['title'] ?? ''),
        'subject' => (string) ($step['mail_subject'] ?? ''),
        'scheduled' => $scheduledCount,
        // scheduled but not sent yet (still in the sending queue)
        'pending' => max(0, $scheduledCount - $c['sent']),
        'rateChange' => ($rate !== null && $previousRate !== null) ? $rate - $previousRate : null,
      ]);
      if ($rate !== null) $previousRate = $rate;
    }
    return $result;
  }

  /**
   * Most clicked links. Query strings and fragments are dropped so the same page reached from
   * different emails (different utm_content, for example) is counted together.
   */
  public function getTopLinks(?string $since, int $idCampaign): array
  {
    $limit = self::LINK_ROWS;
    $where = $this->clickScopeWhere($idCampaign);
    $where = $where === '' ? "WHERE h.url IS NOT NULL AND h.url <> ''" : $where . " AND h.url IS NOT NULL AND h.url <> ''";

    $rows = $this->db()->fetchAll("
      SELECT
        SUBSTRING_INDEX(SUBSTRING_INDEX(h.url, '#', 1), '?', 1) AS link,
        COUNT(*) AS clicks,
        COUNT(DISTINCT CONCAT(h.id_email, ':', h.id_recipient)) AS unique_clicks
      FROM ({$this->humanClicksSql($since)}) h
      {$where}
      GROUP BY link
      ORDER BY unique_clicks DESC, clicks DESC, link
      LIMIT {$limit}
    ");

    $result = [];
    foreach ($rows as $row) {
      $result[] = [
        'url' => (string) $row['link'],
        'clicks' => (int) $row['clicks'],
        'uniqueClicks' => (int) $row['unique_clicks'],
      ];
    }
    return $result;
  }

  /**
   * Human clicks by weekday and hour, Monday first. Times are in the application's time zone,
   * because that is how the clicks were stored.
   */
  public function getHeatmap(?string $since, int $idCampaign): array
  {
    $rows = $this->db()->fetchAll("
      SELECT DAYOFWEEK(h.datetime_clicked) AS dow, HOUR(h.datetime_clicked) AS hr, COUNT(*) AS n
      FROM ({$this->humanClicksSql($since)}) h
      {$this->clickScopeWhere($idCampaign)}
      GROUP BY dow, hr
    ");

    $grid = array_fill(0, 7, array_fill(0, 24, 0));
    $total = 0;
    foreach ($rows as $row) {
      $day = ((int) $row['dow'] + 5) % 7; // MySQL: 1 = Sunday  ->  0 = Monday
      $grid[$day][(int) $row['hr']] += (int) $row['n'];
      $total += (int) $row['n'];
    }

    $max = 0;
    $dayTotals = array_fill(0, 7, 0);
    $hourTotals = array_fill(0, 24, 0);
    foreach ($grid as $d => $hours) {
      foreach ($hours as $h => $n) {
        $max = max($max, $n);
        $dayTotals[$d] += $n;
        $hourTotals[$h] += $n;
      }
    }

    $cells = [];
    foreach ($grid as $d => $hours) {
      foreach ($hours as $h => $n) {
        $cells[$d][$h] = [
          'n' => $n,
          'alpha' => $n > 0 && $max > 0 ? round(0.18 + 0.82 * ($n / $max), 2) : 0,
        ];
      }
    }

    $bestDay = $total > 0 ? array_search(max($dayTotals), $dayTotals, true) : null;
    $bestHour = $total > 0 ? array_search(max($hourTotals), $hourTotals, true) : null;

    return [
      'total' => $total,
      'enough' => $total >= self::MIN_CLICKS_FOR_HEATMAP,
      'minClicks' => self::MIN_CLICKS_FOR_HEATMAP,
      'cells' => $cells,
      'max' => $max,
      'bestDay' => $bestDay,
      'bestDayName' => $bestDay !== null ? self::DAY_NAMES[$bestDay] : null,
      'bestDayShare' => ($total > 0 && $bestDay !== null) ? $dayTotals[$bestDay] / $total : null,
      'bestHour' => $bestHour,
      'bestHourShare' => ($total > 0 && $bestHour !== null) ? $hourTotals[$bestHour] / $total : null,
    ];
  }

  /**
   * How many recorded clicks were left out of every "click" number because they look automated.
   */
  public function getClickQuality(?string $since, int $idCampaign): array
  {
    $sinceWhere = $since !== null ? "c.datetime_clicked >= '{$since}'" : '1 = 1';
    $scope = $idCampaign > 0 ? " AND c.id_email IN ({$this->emailIdsInCampaignSql($idCampaign)})" : '';

    $total = (int) ($this->db()->fetchAll(
      "SELECT COUNT(*) AS n FROM {$this->t('click')} c WHERE {$sinceWhere}{$scope}"
    )[0]['n'] ?? 0);

    $human = (int) ($this->db()->fetchAll("
      SELECT COUNT(*) AS n FROM ({$this->humanClicksSql($since)}) h {$this->clickScopeWhere($idCampaign)}
    ")[0]['n'] ?? 0);

    $excluded = max(0, $total - $human);

    return [
      'total' => $total,
      'human' => $human,
      'excluded' => $excluded,
      'excludedShare' => $total > 0 ? $excluded / $total : null,
    ];
  }

  // ---------------------------------------------------------------------------------------------
  // SQL building blocks
  // ---------------------------------------------------------------------------------------------

  /**
   * Derived table of mails: one row per mail that was sent (or, with $sent = false, that is still
   * waiting to be sent), with the email, campaign step and recipient it belongs to.
   * Columns: id_email, id_campaign, id_recipient, id_mail, datetime_sent, datetime_scheduled, id_schedule.
   */
  private function deliveriesSql(?string $since, int $idCampaign, bool $sent = true): string
  {
    $stateA = $sent ? 'm.datetime_sent IS NOT NULL' : 'm.datetime_sent IS NULL AND m.datetime_scheduled_to_send IS NOT NULL';
    $sinceA = ($sent && $since !== null) ? " AND m.datetime_sent >= '{$since}'" : '';
    $scopeA = $idCampaign > 0 ? " AND r.id_campaign = {$idCampaign}" : '';
    $scopeB = $idCampaign > 0 ? " AND cs.id_campaign = {$idCampaign}" : '';

    return "
      SELECT
        r.id_email AS id_email, r.id_campaign AS id_campaign, r.id AS id_recipient, m.id AS id_mail,
        m.datetime_sent AS datetime_sent, m.datetime_scheduled_to_send AS datetime_scheduled, 0 AS id_schedule
      FROM {$this->t('recipient')} r
      INNER JOIN {$this->t('mail')} m ON m.id = r.id_mail
      WHERE {$stateA} AND r.id_email IS NOT NULL{$sinceA}{$scopeA}
      UNION ALL
      SELECT
        cs.id_email, cs.id_campaign, csr.id_recipient, m.id,
        m.datetime_sent, m.datetime_scheduled_to_send, cs.id
      FROM {$this->t('scheduleRecipient')} csr
      INNER JOIN {$this->t('schedule')} cs ON cs.id = csr.id_campaign_schedule
      INNER JOIN {$this->t('mail')} m ON m.id = csr.id_mail
      WHERE {$stateA} AND cs.id_email IS NOT NULL{$sinceA}{$scopeB}
    ";
  }

  /**
   * Derived table of clicks made by people rather than by software. This is the single definition
   * of a "human click" used by every number on the dashboard.
   * Columns: id, id_email, id_recipient (NULL when unknown), url, datetime_clicked.
   */
  private function humanClicksSql(?string $since): string
  {
    $click = $this->t('click');
    $max = (int) self::MAX_HUMAN_BOT_SCORE;
    $sinceWhere = $since !== null ? " AND c.datetime_clicked >= '{$since}'" : '';

    $burst = '';
    if (self::SCANNER_MIN_DISTINCT_LINKS > 0) {
      $n = (int) self::SCANNER_MIN_DISTINCT_LINKS;
      $w = (int) self::SCANNER_WINDOW_SECONDS;
      $burst = "
        AND (
          SELECT COUNT(DISTINCT c2.url) FROM {$click} c2
          WHERE c2.id_email = c.id_email AND c2.id_recipient = c.id_recipient
            AND c2.datetime_clicked BETWEEN c.datetime_clicked - INTERVAL {$w} SECOND AND c.datetime_clicked + INTERVAL {$w} SECOND
        ) < {$n}
      ";
    }

    return "
      SELECT c.id, c.id_email, NULLIF(c.id_recipient, 0) AS id_recipient, c.url, c.datetime_clicked
      FROM {$click} c
      WHERE IFNULL(c.bot_score, 0) <= {$max}{$sinceWhere}{$burst}
    ";
  }

  /**
   * Cohort query: for the mails sent in the period, count what happened to them.
   * Always returns the metric columns below; $keys / $groupBy / $where / $tail shape the grouping.
   *
   *   sent, reached (distinct recipients), clicked (mails with at least one human click),
   *   unsubscribed / invalid (distinct recipients currently flagged with that status)
   */
  private function cohortQuery(?string $since, int $idCampaign, string $keys = '', string $groupBy = '', string $where = '', string $tail = ''): string
  {
    $metrics = "
      COUNT(*) AS sent,
      COUNT(DISTINCT d.id_recipient) AS reached,
      COUNT(DISTINCT CASE WHEN k.id_recipient IS NOT NULL THEN CONCAT(d.id_email, ':', d.id_recipient) END) AS clicked,
      COUNT(DISTINCT CASE WHEN s.is_unsubscribed = 1 THEN d.id_recipient END) AS unsubscribed,
      COUNT(DISTINCT CASE WHEN s.is_invalid = 1 THEN d.id_recipient END) AS invalid
    ";

    return "
      SELECT " . ($keys !== '' ? $keys . ', ' : '') . "{$metrics}
      FROM ({$this->deliveriesSql($since, $idCampaign)}) d
      LEFT JOIN {$this->t('recipient')} r ON r.id = d.id_recipient
      LEFT JOIN {$this->t('status')} s ON s.email = r.email
      LEFT JOIN (
        SELECT DISTINCT h.id_email, h.id_recipient
        FROM ({$this->humanClicksSql($since)}) h
        WHERE h.id_recipient IS NOT NULL
      ) k ON k.id_email = d.id_email AND k.id_recipient = d.id_recipient
      " . ($where !== '' ? "WHERE {$where}" : '') . "
      " . ($groupBy !== '' ? "GROUP BY {$groupBy}" : '') . "
      {$tail}
    ";
  }

  /** Subquery listing the emails that belong to a campaign (through its schedule or its recipients). */
  private function emailIdsInCampaignSql(int $idCampaign): string
  {
    return "
      SELECT cs.id_email FROM {$this->t('schedule')} cs WHERE cs.id_campaign = {$idCampaign} AND cs.id_email IS NOT NULL
      UNION
      SELECT r.id_email FROM {$this->t('recipient')} r WHERE r.id_campaign = {$idCampaign} AND r.id_email IS NOT NULL
    ";
  }

  /** WHERE clause limiting the human-clicks derived table `h` to one campaign (empty when no campaign is chosen). */
  private function clickScopeWhere(int $idCampaign): string
  {
    return $idCampaign > 0 ? "WHERE h.id_email IN ({$this->emailIdsInCampaignSql($idCampaign)})" : '';
  }

  // ---------------------------------------------------------------------------------------------
  // Helpers
  // ---------------------------------------------------------------------------------------------

  /**
   * Casts the metric columns and adds the three rates. A rate is null (not 0) when its
   * denominator is 0, so the page can show a dash instead of a misleading 0 %.
   */
  private function withRates(array $row): array
  {
    $row['sent'] = (int) ($row['sent'] ?? 0);
    $row['reached'] = (int) ($row['reached'] ?? 0);
    $row['clicked'] = (int) ($row['clicked'] ?? 0);
    $row['unsubscribed'] = (int) ($row['unsubscribed'] ?? 0);
    $row['invalid'] = (int) ($row['invalid'] ?? 0);

    $row['clickRate'] = $row['sent'] > 0 ? $row['clicked'] / $row['sent'] : null;
    $row['unsubscribedRate'] = $row['reached'] > 0 ? $row['unsubscribed'] / $row['reached'] : null;
    $row['invalidRate'] = $row['reached'] > 0 ? $row['invalid'] / $row['reached'] : null;

    return $row;
  }

  /**
   * Continuous list of bucket keys (days as Y-m-d, months as Y-m) from the start of the period
   * (or the first bucket that has data, for "all time") up to now.
   *
   * @param string[] $dataKeys Keys that have data; used to find the start of an "all time" report.
   *
   * @return string[]
   */
  private function bucketKeys(string $granularity, ?string $since, array $dataKeys): array
  {
    if ($since !== null) {
      $start = strtotime($since);
    } else {
      if (!$dataKeys) return [];
      sort($dataKeys);
      $start = strtotime($dataKeys[0] . ($granularity === 'day' ? '' : '-01'));
    }

    $keys = [];
    if ($granularity === 'day') {
      $cursor = strtotime(date('Y-m-d', $start));
      $end = strtotime(date('Y-m-d'));
      while ($cursor <= $end) {
        $keys[] = date('Y-m-d', $cursor);
        $cursor = strtotime('+1 day', $cursor);
      }
    } else {
      $cursor = strtotime(date('Y-m-01', $start));
      $end = strtotime(date('Y-m-01'));
      while ($cursor <= $end) {
        $keys[] = date('Y-m', $cursor);
        $cursor = strtotime('+1 month', $cursor);
      }
      if (count($keys) > self::MAX_MONTH_BUCKETS) $keys = array_slice($keys, -self::MAX_MONTH_BUCKETS);
    }
    return $keys;
  }

  /**
   * @param string[] $keys
   * @param array<string, int> $values
   *
   * @return array{items: array<int, array{key: string, value: int, pct: float}>, max: int, total: int}
   */
  private function bars(array $keys, array $values): array
  {
    $max = 0;
    $total = 0;
    foreach ($keys as $key) {
      $max = max($max, $values[$key] ?? 0);
      $total += $values[$key] ?? 0;
    }

    $items = [];
    foreach ($keys as $key) {
      $value = $values[$key] ?? 0;
      $items[] = [
        'key' => $key,
        'value' => $value,
        // tiny but non-zero values stay visible
        'pct' => $max > 0 ? ($value > 0 ? max(4.0, round($value / $max * 100, 1)) : 0.0) : 0.0,
      ];
    }

    return ['items' => $items, 'max' => $max, 'total' => $total];
  }

  /** Runs one dashboard section; on failure logs the details and returns the fallback. */
  private function section(array &$report, string $name, callable $load, mixed $fallback): mixed
  {
    try {
      return $load();
    } catch (\Throwable $e) {
      $report['errors'][$name] = true;
      $this->logger()->error('EmailMarketing dashboard: section `' . $name . '` failed: ' . $e->getMessage());
      return $fallback;
    }
  }

  /** Quoted table name for a logical table, read from the model that owns it. */
  private function t(string $name): string
  {
    if (!$this->tables) {
      /** @var Models\Campaign $campaign */
      $campaign = $this->getModel(Models\Campaign::class);
      /** @var Models\Email $email */
      $email = $this->getModel(Models\Email::class);
      /** @var Models\Recipient $recipient */
      $recipient = $this->getModel(Models\Recipient::class);
      /** @var Models\RecipientStatus $status */
      $status = $this->getModel(Models\RecipientStatus::class);
      /** @var Models\EmailClick $click */
      $click = $this->getModel(Models\EmailClick::class);
      /** @var Models\CampaignSchedule $schedule */
      $schedule = $this->getModel(Models\CampaignSchedule::class);
      /** @var Models\CampaignScheduleRecipient $scheduleRecipient */
      $scheduleRecipient = $this->getModel(Models\CampaignScheduleRecipient::class);
      /** @var Mail $mail */
      $mail = $this->getModel(Mail::class);

      $this->tables = [
        'campaign' => $campaign->table,
        'email' => $email->table,
        'recipient' => $recipient->table,
        'status' => $status->table,
        'click' => $click->table,
        'schedule' => $schedule->table,
        'scheduleRecipient' => $scheduleRecipient->table,
        'mail' => $mail->table,
      ];
    }

    return '`' . str_replace('`', '', $this->tables[$name]) . '`';
  }

}
