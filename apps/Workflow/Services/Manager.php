<?php

namespace Hubleto\App\Community\Workflow\Services;

class Manager extends \Hubleto\Erp\Core
{

  /** @var array<string, Workflow> */
  protected array $workflowLoaders = [];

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
    $this->appManager()->initIntegrations('Workflow');
    return array_keys($this->workflowLoaders);
  }

  /** @return Workflow */
  public function getWorkflowLoaderForGroup(string $group): null|Workflow
  {
    $this->appManager()->initIntegrations('Workflow');
    return $this->workflowLoaders[$group] ?? null;
  }

  public function getWorkflow(string $workflowClass): Workflow
  {
    $this->appManager()->initIntegrations('Workflow');
    return $this->workflowLoaders[$workflowClass];
  }

}
