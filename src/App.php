<?php declare(strict_types=1);

namespace Hubleto\Erp;

class App extends \Hubleto\Framework\App
{

  public function getJavascriptAssetsUrls(): array
  {
    if (!file_exists($this->srcFolder . '/Loader.tsx')) return [];

    $urls = [];

    switch ($this->manifest['appType']) {
      case 'community':
        $urls[] = $this->env()->assetsCompiledUrl . '/js/community/' . $this->shortName . '.js';
      break;
      case 'external':
        $urls[] = $this->env()->assetsCompiledUrl . '/js/external/' . $this->shortName . '.js';
      break;
      case 'custom':
        $urls[] = $this->env()->assetsCompiledUrl . '/js/custom/' . $this->shortName . '.js';
      break;
    }

    return $urls;
  }

  public function getMcpTools(): array
  {
    return [];
  }

  /**
   * Generates demo data of the app: runs the class <app namespace>\Demo\GenerateDemoData
   * (see Interfaces\DemoDataGeneratorInterface) if the app has it. Apps may still override this method.
   *
   * @return void
   */
  public function generateDemoData(): void
  {
    $generatorClass = $this->namespace . '\\Demo\\GenerateDemoData';
    if (class_exists($generatorClass)) {
      $generator = $this->getService($generatorClass);
      if ($generator instanceof Interfaces\DemoDataGeneratorInterface) {
        $generator->generate();
      }
    }
  }

  function secondSidebarTitle(): string
  {
    return '
      <div class="app-main-title"><a href="' . $this->env()->projectUrl . '/' . $this->manifest['rootUrlSlug'] . '">
        <i class="mr-2 ' . $this->manifest['icon'] . '"></i>
        ' . $this->translate($this->manifest['name']) . '
      </a></div>
    ';

  }

  function secondSidebarButton(string $url, string $icon, string $title, int $badge = 0): string
  {
    return '<a
      class="btn ' . ($url == $this->env()->requestedUri ? "btn-primary" : "btn-transparent") . '"
      href="' . $this->env()->projectUrl . '/' .  $url . '">
        <span class="icon"><i class="' . $icon . '"></i></span>
        <span class="text">' . $this->translate($title) . '</span>
        ' . ($badge > 0 ? '<span class="badge badge-danger ml-auto">' . $badge . '</span>' : '') . '
      </a>
    ';
  }
}
