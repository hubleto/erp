<?php

namespace Hubleto\Erp\Cli\Agent\App;

class Install extends \Hubleto\Erp\Cli\Agent\Command
{
  public function run(): void
  {
    $appNamespace = $this->appManager()->sanitizeAppNamespace((string) ($this->arguments[3] ?? ''));
    $forceInstall = (bool) ($this->arguments[4] ?? false);

    if (empty($appNamespace)) {
      $this->terminal()->red("What app you want to install? Usage: php hubleto app install <APP_NAME>\n");
    }

    if (!is_file($this->env()->projectFolder . "/ConfigEnv.php")) {
      $this->terminal()->red("ConfigEnv.php file is missing. Run `php hubleto init` first.\n");
      return;
    }

    require_once($this->env()->projectFolder . "/ConfigEnv.php");

    $installedBefore = array_keys($this->appManager()->getInstalledAppNamespaces());

    // round 1: tables and configuration of the app and of its not yet installed dependencies
    $this->appManager()->installApp(1, $appNamespace, [], $forceInstall);

    // rounds 2 and 3 (default permissions, foreign keys) for every app installed in round 1,
    // in the order of installation, so that dependencies are completed too
    $installedNow = array_diff(array_keys($this->appManager()->getInstalledAppNamespaces()), $installedBefore);
    if ($forceInstall && !in_array($appNamespace, $installedNow)) $installedNow[] = $appNamespace;

    foreach ([2, 3] as $round) {
      foreach ($installedNow as $installedAppNamespace) {
        $this->appManager()->installApp($round, $installedAppNamespace, [], true);
      }
    }

    $this->terminal()->cyan("{$appNamespace} installed successfully. Run `npm install & npm run build` to compile its React components.\n");
  }
}
