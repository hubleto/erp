<?php

namespace Hubleto\App\Community\Notifications\Services;

class Digest extends \Hubleto\Erp\Core
{

  /**
   * [Description for getDailyDigestForUser]
   *
   * @param array $user
   * 
   * @return array
   * 
   */
  public function getDailyDigestForUser(array $user, string $date): array
  {
    $dailyDigest = [];

    $apps = $this->appManager()->getEnabledApps();
    foreach ($apps as $appNamespace => $app) {
      $appDigest = [];

      $dailyDigestClass = '\\' . $appNamespace . '\\Controllers\\Api\\DailyDigest';
      if (class_exists($dailyDigestClass)) {
        $dailyDigestController = $this->getService($dailyDigestClass);
        $dailyDigestController->user = $user;
        $dailyDigestController->date = $date;
        $appDigest = $dailyDigestController->response();
      }

      if (count($appDigest) > 0) {
        $dailyDigest[$appNamespace] = $appDigest;
      }
    }

    return $dailyDigest;
  }

}
