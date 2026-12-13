<?php

namespace Hubleto\App\Community\Logs\Controllers;

class LogViewer extends \Hubleto\Erp\Controller
{

  /**
   * Returns breadcrumbs of the controller.
   *
   * @return array
   */
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'logs', 'content' => $this->translate('Logs') ],
      [ 'url' => 'logs/usage', 'content' => $this->translate('Usage') ],
    ]);
  }

  /**
   * Logs which can be browsed in the log viewer.
   * In 'file' (path relative to the log folder), {Y}, {m} and {d} are replaced with the year, month and day of the log.
   *
   * @return array<string, array{title: string, icon: string, file: string}>
   */
  public function getLogs(): array
  {
    return [
      'usage' => [
        'title' => $this->translate('Usage'),
        'icon' => 'fas fa-chart-line',
        'file' => 'usage/{Y}-{m}-{d}.log',
      ],
      'core-info' => [
        'title' => $this->translate('Core/Info'),
        'icon' => 'fas fa-circle-info',
        'file' => 'core/{Y}/{m}/{d}/info.log',
      ],
      'core-debug' => [
        'title' => $this->translate('Core/Debug'),
        'icon' => 'fas fa-bug',
        'file' => 'core/{Y}/{m}/{d}/debug.log',
      ],
    ];
  }

  /**
   * Returns dates (Y-m-d, newest first) for which a log file matching $filePattern exists.
   *
   * @param string $logFolder
   * @param string $filePattern See getLogs().
   *
   * @return array<int, string>
   */
  public function getAvailableDates(string $logFolder, string $filePattern): array
  {
    if (empty($logFolder) || !is_dir($logFolder)) return [];

    $glob = str_replace(
      ['{Y}', '{m}', '{d}'],
      ['[0-9][0-9][0-9][0-9]', '[0-9][0-9]', '[0-9][0-9]'],
      $filePattern
    );

    $regex = '/^' . str_replace(
      ['\{Y\}', '\{m\}', '\{d\}'],
      ['(?<Y>\d{4})', '(?<m>\d{2})', '(?<d>\d{2})'],
      preg_quote($filePattern, '/')
    ) . '$/';

    $dates = [];
    foreach (glob($logFolder . '/' . $glob) ?: [] as $path) {
      $relativePath = substr($path, strlen($logFolder) + 1);
      if (preg_match($regex, $relativePath, $m)) {
        $dates[] = $m['Y'] . '-' . $m['m'] . '-' . $m['d'];
      }
    }

    rsort($dates);

    return $dates;
  }

  public function prepareView(): void
  {
    parent::prepareView();

    $logs = $this->getLogs();
    $logFolder = $this->config()->getAsString('logFolder');

    $log = $this->router()->urlParamAsString('log');
    $date = $this->router()->urlParamAsString('date');

    if (!isset($logs[$log])) $log = '';

    // step 1 = select log, step 2 = browse by date, step 3 = show log
    $step = 1;

    if ($log != '') {
      $step = 2;

      $dates = $this->getAvailableDates($logFolder, $logs[$log]['file']);

      $datesByMonth = [];
      foreach ($dates as $d) {
        $datesByMonth[substr($d, 0, 7)][] = $d;
      }

      $this->viewParams['dates'] = $dates;
      $this->viewParams['datesByMonth'] = $datesByMonth;

      // $date is used in the file path only if it is one of the dates found in the log folder
      $dateIndex = array_search($date, $dates, true);
      if ($dateIndex !== false) {
        $step = 3;

        [$year, $month, $day] = explode('-', $date);
        $logFile = str_replace(['{Y}', '{m}', '{d}'], [$year, $month, $day], $logs[$log]['file']);

        $this->viewParams['date'] = $date;
        $this->viewParams['newerDate'] = $dates[$dateIndex - 1] ?? '';
        $this->viewParams['olderDate'] = $dates[$dateIndex + 1] ?? '';
        $this->viewParams['logFileContent'] = (string) file_get_contents($logFolder . '/' . $logFile);
      }
    }

    $this->viewParams['logs'] = $logs;
    $this->viewParams['log'] = $log;
    $this->viewParams['step'] = $step;

    $this->setView('@Hubleto:App:Community:Logs/LogViewer.twig');
  }

}
