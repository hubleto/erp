<?php

namespace Hubleto\App\Community\AiAssistent;

class Loader extends \Hubleto\Erp\App
{
  public bool $permittedForAllUsers = true;

  // init
  public function init(): void
  {
    parent::init();

    // routes
    $this->getService(Initializers\Routes::class)->init($this);

    // settings (Settings app)
    $this->getService(Initializers\Settings::class)->init($this);

    // app menu (Desktop app)
    $this->getService(Initializers\Desktop::class)->init($this);
  }

  // upgradeSchema
  public function installApp(int $round): void
  {
    if ($round == 1) {
      // DO NOT DELETE FOLLOWING LINE, OR `php hubleto` WILL NOT GENERATE CODE HERE
      //@hubleto-cli:upgrade-schema
    }
    if ($round == 2) {
      // do something in the 2nd round, if required
    }
    if ($round == 3) {
      // do something in the 3rd round, if required
    }
  }

  // generateDemoData
  public function generateDemoData(): void
  {
    // Create any demo data to promote your app.
  }

  /**
   * [Description for renderSecondSidebar]
   *
   * @return string
   *
   */
  public function renderSecondSidebar(): string
  {
    return '
      ' . $this->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $this->secondSidebarButton('ai-assistant/settings', 'fas fa-cog', 'Settings') . '
      </div>
    ';
  }

}
