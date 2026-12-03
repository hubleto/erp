<?php

namespace Hubleto\App\Community\EmailMarketing\Controllers;

use Hubleto\App\Community\EmailMarketing\Services\Analytics as AnalyticsService;

/**
 * Landing page of the Email marketing app: the campaign dashboard.
 *
 * URL parameters:
 *   days        7, 30, 90, 365 or 0 (all time). Default 30.
 *   idCampaign  Limit everything to one campaign. Default: all campaigns.
 */
class Analytics extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();

    $days = $this->router()->urlParamAsInteger('days', AnalyticsService::DEFAULT_PERIOD);
    $idCampaign = $this->router()->urlParamAsInteger('idCampaign', 0);

    /** @var AnalyticsService $analytics */
    $analytics = $this->getService(AnalyticsService::class);

    $this->viewParams['report'] = $analytics->buildReport($days, $idCampaign);
    $this->viewParams['periods'] = AnalyticsService::PERIODS;
    $this->viewParams['dayNames'] = AnalyticsService::DAY_NAMES;
    $this->viewParams['numberFormat'] = [
      'decimals' => $this->locale()->getDecimalsSeparator(),
      'thousands' => $this->locale()->getThousandsSeparator(),
    ];
    // Hubleto sets PHP's default time zone from the locale settings, and stores datetimes in it
    $this->viewParams['timezone'] = date_default_timezone_get();
    $this->viewParams['humanClickRule'] = [
      'maxBotScore' => AnalyticsService::MAX_HUMAN_BOT_SCORE,
      'scannerLinks' => AnalyticsService::SCANNER_MIN_DISTINCT_LINKS,
      'scannerSeconds' => AnalyticsService::SCANNER_WINDOW_SECONDS,
    ];

    $this->setView('@Hubleto:App:Community:EmailMarketing/Analytics.twig');
  }

}
