<?php

namespace Hubleto\Erp\Cli\Agent\App;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\Erp\Cli\Agent\CommandInit;
use Hubleto\Erp\Installer\Installer;

/**
 * Returns all installed apps to their 'factory' state: erases all their data, configuration and users and installs them again.
 * ConfigEnv.php and uploaded files are not changed. The first administrator is created again with a new password.
 */
class ResetAll extends \Hubleto\Erp\Cli\Agent\Command
{
  public function run(): void
  {
    if (!is_file($this->env()->projectFolder . "/ConfigEnv.php")) {
      $this->terminal()->red("ConfigEnv.php file is missing. Run `php hubleto init` first.\n");
      return;
    }

    require_once($this->env()->projectFolder . "/ConfigEnv.php");

    $this->appManager()->init();

    // everything what is needed from the current installation is collected before anything is erased
    $appsToInstall = $this->getAppsToInstall();
    $tables = $this->getTables(array_keys($appsToInstall));
    $installer = $this->createInstaller();

    $dbName = $this->config()->getAsString('db_name');

    $this->terminal()->red("All data of " . count($appsToInstall) . " apps in the database `{$dbName}` will be ERASED: all records, settings and users.\n");
    $this->terminal()->red("This cannot be undone.\n");
    $this->terminal()->yellow("Administrator {$installer->adminEmail} will be created again with a new password.\n");

    if ($this->terminal()->read("Type 'yes' to erase everything, anything else to cancel") !== 'yes') {
      $this->terminal()->cyan("Cancelled. Nothing was changed.\n");
      return;
    }

    $this->terminal()->cyan("  -> Erasing data.\n");
    $this->eraseData($tables);

    $this->terminal()->cyan("  -> Reinstalling all apps.\n");
    $this->authProvider()->setUserLanguage($installer->language);
    $installer->installBaseModels();

    foreach ([1, 2, 3] as $round) {
      foreach ($appsToInstall as $appNamespace => $appConfig) {
        // in round 1 the app may be already installed as a dependency, second run would duplicate its default records
        if ($round == 1 && $this->appManager()->isAppInstalled($appNamespace)) continue;
        $this->appManager()->installApp($round, $appNamespace, $appConfig, true);
      }
    }

    $this->terminal()->cyan("  -> Adding default company and admin user.\n");
    $installer->addCompanyAndAdminUser();

    $this->terminal()->green("All apps are in their 'factory' state.\n");
    $this->terminal()->green("Your login is: {$installer->adminEmail}\n");
    $this->terminal()->green("Your password is: {$installer->adminPassword}\n");
  }

  /**
   * Returns installed apps in the order of installation used by `php hubleto init`. Other apps are the last.
   *
   * @return array<string, array> [ app namespace => app configuration ]
   */
  protected function getAppsToInstall(): array
  {
    $installed = [];
    foreach (array_keys($this->appManager()->getInstalledAppNamespaces()) as $appNamespace) {
      if (!$this->appManager()->isAppInstalled($appNamespace)) continue;
      if (!class_exists($appNamespace . '\\Loader')) {
        $this->terminal()->yellow("{$appNamespace} does not exist anymore. It will not be installed again and its tables will be kept.\n");
        continue;
      }
      $installed[$appNamespace] = [];
    }

    $apps = [];
    foreach ($this->getService(CommandInit::class)->packages as $appsInPackage) {
      foreach ($appsInPackage as $loaderClass => $appConfig) {
        $appNamespace = $this->appManager()->sanitizeAppNamespace($loaderClass);
        if (isset($installed[$appNamespace])) $apps[$appNamespace] = $appConfig;
      }
    }

    return $apps + $installed;
  }

  /**
   * @param array<string> $appNamespaces
   *
   * @return array<string> Names of tables of all models of the apps.
   */
  protected function getTables(array $appNamespaces): array
  {
    $tables = [];
    foreach ($appNamespaces as $appNamespace) {
      foreach ($this->appManager()->createAppInstance($appNamespace)->getAvailableModelClasses() as $modelClass) {
        $table = $this->getModel($modelClass)->table;
        if (!empty($table)) $tables[$table] = $table;
      }
    }
    return array_values($tables);
  }

  /**
   * Creates the installer with the current name of the company and with the first active administrator.
   *
   * @return Installer
   */
  protected function createInstaller(): Installer
  {
    $admin = $this->getModel(User::class)->record
      ->where('type', User::TYPE_ADMINISTRATOR)
      ->where('is_active', true)
      ->orderBy('id')
      ->first()
    ;
    if (!$admin) throw new \Exception("No active administrator was found. Nothing was changed.");

    $config = $this->config();

    return new Installer(
      'local-env',
      $config->getAsString('accountUid'),
      $config->getAsString('accountFullName', 'My Company'),
      (string) $admin->first_name,
      (string) $admin->last_name,
      (string) $admin->nick,
      (string) ($admin->login ?: $admin->email),
      \Hubleto\Framework\Helper::randomPassword(),
      $config->getAsString('rewriteBase'),
      $this->env()->projectFolder,
      $this->env()->releaseFolder,
      $this->env()->secureFolder,
      $this->env()->projectUrl,
      $config->getAsString('assetsUrl'),
      $config->getAsString('db_host'),
      $config->getAsString('db_name'),
      $config->getAsString('db_user'),
      $config->getAsString('db_password'),
      '', '', '', '', '', // SMTP is not used, the new password is printed
      (string) ($admin->language ?: 'en')
    );
  }

  /**
   * Drops the tables and the configuration stored in the database, including versions of installed migrations.
   *
   * @param array<string> $tables
   *
   * @return void
   */
  protected function eraseData(array $tables): void
  {
    $this->db()->execute("set foreign_key_checks = 0");
    try {
      foreach ([...$tables, 'config'] as $table) {
        $this->db()->execute("drop table if exists `" . str_replace('`', '', $table) . "`");
      }
    } finally {
      $this->db()->execute("set foreign_key_checks = 1");
    }

    foreach (['apps', 'models', 'user'] as $path) {
      $this->config()->set($path, []);
    }
  }
}
