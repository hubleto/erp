<?php

namespace Hubleto\App\Community\Logs\Services;

use Hubleto\App\Community\Logs\Models\RequestLog;

/**
 * Logs requests of signed-in users into logs_requests.
 */
class RequestLogger extends \Hubleto\Erp\Core
{

  /**
   * Logs the current request, if a user is signed in.
   *
   * @param string $message
   *
   * @return void
   */
  public function logRequest(string $message = ''): void
  {
    if ((bool) $this->authProvider()->getUserId()) {

      $urlParams = $this->router()->getUrlParams();
      $mRequestLog = $this->getModel(RequestLog::class);

      $paramsStr = count($urlParams) == 0 ? '' : json_encode($urlParams);
      $mRequestLog->record->recordCreate([
        'datetime' => date('Y-m-d H:i:s'),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        'route' => trim($this->router()->getRoute(), '/'),
        'params' => strlen($paramsStr) < 255 ? $paramsStr : '',
        'message' => $message,
        'id_user' => $this->authProvider()->getUserId(),
      ]);
    }
  }

  /**
   * Returns namespaces of up to 5 apps most recently used by the signed-in user in the last 7 days.
   *
   * @return array<int, string>
   */
  public function getRecentlyUsedAppNamespaces(): array
  {

    $usedAppNamespaces = [];

    $mRequestLog = $this->getModel(RequestLog::class);
    $requestLogs = $mRequestLog->record
      ->where('id_user', $this->authProvider()->getUserId())
      ->where('datetime', '>=', date("Y-m-d", strtotime("-7 days")))
      ->orderBy('datetime', 'desc')
      ->get()
      ?->toArray()
    ;

    $installedAppsByUrlSlug = [];
    foreach ($this->appManager()->getEnabledApps() as $app) {
      $installedAppsByUrlSlug[$app->manifest['rootUrlSlug']] = $app;
    }

    foreach ($requestLogs as $log) {
      if (strpos($log['route'], '/') === false) {
        $rootUrlSlug = $log['route'];
      } else {
        $rootUrlSlug = substr($log['route'], 0, strpos($log['route'], '/'));
      }
      $usedApp = $installedAppsByUrlSlug[$rootUrlSlug] ?? null;
      if ($usedApp) {
        $usedAppNamespaces[] = $usedApp->namespace;
      }
    }

    return array_slice(array_unique($usedAppNamespaces), 0, 5);
  }

}
