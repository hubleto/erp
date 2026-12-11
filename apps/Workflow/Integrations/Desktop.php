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
   * Registers integrations of the app with the Desktop app.
   *
   * @param \Hubleto\Erp\App $app The Workflow app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;
  }

  /**
   * Returns items of the app menu. Called by the Desktop app only when the app is activated.
   *
   * @return array<int, array{url: string, title: string, icon: string}>
   */
  public function getAppMenuItems(): array
  {
    return [
      ['url' => 'workflow/history', 'title' => $this->app->translate('History'), 'icon' => 'fas fa-envelope'],
    ];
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
