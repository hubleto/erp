<?php

namespace Hubleto\App\Community\Workflow\Services;

class Integrations extends \Hubleto\Erp\Core implements \Hubleto\Framework\Interfaces\AppIntegrationInterface
{

  /** @var array<string, Workflow> */
  protected array $workflowLoaders = [];

  /**
   * Initializes the service.
   *
   * @return void
   */
  public function init(): void
  {
  }

  /**
   * Loads integrations of all enabled apps with the Workflow app (their Integrations\Workflow classes).
   * Called by getters before they read registered items.
   *
   * @return void
   */
  public function lazyLoadIntegrations(): void
  {
    $this->appManager()->initIntegrations('Workflow');
  }

  public function addWorkflowGroup(\Hubleto\Framework\Interfaces\AppInterface $app, string $group, string $workflowClass): void
  {
    $workflow = $this->getService($workflowClass);
    if ($workflow instanceof Workflow) {
      $workflow->app = $app;
      if (!isset($this->workflowLoaders[$group])) $this->workflowLoaders[$group] = null;
      $this->workflowLoaders[$group] = $workflow;
    }
  }

  public function getWorkflowGroups(): array
  {
    $this->lazyLoadIntegrations();
    return array_keys($this->workflowLoaders);
  }

  /** @return Workflow */
  public function getWorkflowLoaderForGroup(string $group): null|Workflow
  {
    $this->lazyLoadIntegrations();
    return $this->workflowLoaders[$group] ?? null;
  }

  public function getWorkflow(string $workflowClass): Workflow
  {
    $this->lazyLoadIntegrations();
    return $this->workflowLoaders[$workflowClass];
  }

}
