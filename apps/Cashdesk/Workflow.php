<?php

namespace Hubleto\App\Community\Cashdesk;

/**
 * Workflow of receipts (group 'receipts').
 */
class Workflow extends \Hubleto\App\Community\Workflow\Services\Workflow
{

  /**
   * Items for the kanban of the workflow. Receipts are not shown in the kanban.
   *
   * @param int $idWorkflow
   * @param array $filters
   *
   * @return array
   */
  public function loadItems(int $idWorkflow, array $filters): array
  {
    return [];
  }

}
