<?php

namespace Hubleto\App\Community\Workflow\Integrations;

use Hubleto\App\Community\Workflow\Models;

/**
 * Integration of the Workflow app with the Desktop app: items of the app menu and the second sidebar. Initialized by the Desktop app when it needs it.
 */
class Desktop extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers items of the app menu in the app menu manager.
   * Items are shown in the menu of the app only when the app is activated.
   *
   * @param \Hubleto\Erp\App $app The Workflow app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Desktop\Services\Integrations */
    $desktopIntegrations = $this->getService(\Hubleto\App\Community\Desktop\Services\Integrations::class);
    $desktopIntegrations->addAppMenuItem($this->app, 'workflow/history', $this->app->translate('History'), 'fas fa-envelope');
  }

  /**
   * Renders the second sidebar of the app. Called by the Desktop app when the app is activated.
   *
   * @return string
   */
  public function renderSecondSidebar(): string
  {
    $mWorkflow = $this->getModel(Models\Workflow::class);

    $workflowButtonsHtml = '<div class="list dense border-none">';
    foreach ($mWorkflow->record->where('show_in_kanban', true)->orderBy('order')->get() as $workflow) {
      $workflowButtonsHtml .= '
        <a
          class="
            btn btn-list-item ' . ($workflow->id == $this->router()->urlParamAsInteger('idWorkflow') ? "btn-active" : "btn-transparent") . '
          "
          href="' . $this->env()->projectUrl . '/workflow/' . $workflow->id . '"
        >
          <span class="text">' . $workflow->name . '</span>
        </a>
      ';
    }
    $workflowButtonsHtml .= '</div>';

    return '
      ' . $this->app->secondSidebarTitle() . '
      <div class="app-sidebar-buttons">
        ' . $workflowButtonsHtml . '
        <br/>
        ' . $this->app->secondSidebarButton('workflow/workflows', 'fas fa-timeline', 'Workflows') . '
        ' . $this->app->secondSidebarButton('workflow/steps', 'fas fa-circle-dot', 'Steps') . '
      </div>
    ';
  }

}
