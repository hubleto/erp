<?php declare(strict_types=1);

namespace Hubleto\Erp\Cli\Agent\App;

/**
 * Runs PHPUnit tests of an app, i.e. tests in the `Tests` folder of the app.
 */
class Test extends \Hubleto\Erp\Cli\Agent\Command
{
  public function run(): void
  {
    if (empty($this->arguments[3])) {
      $this->terminal()->white("Usage:\n");
      $this->terminal()->white("  Run all tests in app: php hubleto app test <appNamespace>\n");
      $this->terminal()->white("  Run a specific test: php hubleto app test <appNamespace> <testName>\n");
      return;
    }

    $appNamespace = $this->appManager()->sanitizeAppNamespace((string) $this->arguments[3]);
    $testName = (string) ($this->arguments[4] ?? '');

    $this->appManager()->init();
    $app = $this->appManager()->getApp($appNamespace);

    if (!$app) {
      throw new \Exception("App '{$appNamespace}' does not exist or is not installed.");
    }

    $testsFolder = $app->srcFolder . '/Tests';
    if (!is_dir($testsFolder)) {
      throw new \Exception("App '{$appNamespace}' does not have any tests. Create them in folder '{$testsFolder}'.");
    }

    $projectFolder = $this->env()->projectFolder;
    $phpUnit = $projectFolder . '/vendor/phpunit/phpunit/phpunit';
    if (!is_file($phpUnit)) {
      throw new \Exception("PHPUnit is not installed. Run `composer require --dev phpunit/phpunit` first.");
    }

    // test.php signs in the user who runs the tests
    $command = [PHP_BINARY, $phpUnit, '--bootstrap', $projectFolder . '/test.php'];
    if ($testName !== '') array_push($command, '--filter', $testName);
    $command[] = $testsFolder;

    // array instead of a string: arguments do not go through a shell, so they do not need to be escaped
    $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $projectFolder);
    if (!is_resource($process)) {
      throw new \Exception('PHPUnit could not be started.');
    }

    $exitCode = proc_close($process);
    if ($exitCode !== 0) exit($exitCode);
  }
}
