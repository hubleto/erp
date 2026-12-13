<?php

namespace Hubleto\App\Community\Tools\Integrations;

/**
 * Integration of the Tools app with the Desktop app: the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Tools app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;
  }

  /**
   * Renders the second sidebar of the app, listing all tools registered by apps. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    /** @var \Hubleto\App\Community\Tools\Services\Integrations */
    $toolsIntegrations = $this->getService(\Hubleto\App\Community\Tools\Services\Integrations::class);

    $requestedUri = $this->env()->requestedUri;

    $buttonsHtml = '';
    foreach ($toolsIntegrations->getTools() as $tool) {
      // not using $this->app->secondSidebarButton(), because titles of tools are already translated by apps providing them
      $buttonsHtml .= '
        <a
          class="btn ' . ($tool['url'] == $requestedUri ? 'btn-primary' : 'btn-transparent') . '"
          href="' . $this->env()->projectUrl . '/' . $tool['url'] . '"
        >
          <span class="icon"><i class="' . $tool['icon'] . '"></i></span>
          <span class="text">' . htmlspecialchars($tool['title']) . '</span>
        </a>
      ';
    }

    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="flex flex-col gap-2">
        ' . $buttonsHtml . '
      </div>
    ';
  }

}
