<?php declare(strict_types=1);

namespace Hubleto\Erp\Interfaces;

/**
 * Generator of demo data of an app. An app provides it as the class <app namespace>\Demo\GenerateDemoData
 * (file Demo/GenerateDemoData.php in the app folder). App::generateDemoData() runs it, so the app
 * does not need to override generateDemoData() in its Loader.
 */
interface DemoDataGeneratorInterface
{

  /**
   * Generates demo data of the app.
   *
   * @return void
   */
  public function generate(): void;

}
