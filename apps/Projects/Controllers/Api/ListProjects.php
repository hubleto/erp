<?php

namespace Hubleto\App\Community\Projects\Controllers\Api;

use Hubleto\App\Community\Projects\Models\Project;
use Hubleto\App\Community\Projects\Services\ProjectApi;

/**
 * Lists all projects that the user of the API key may read, open and closed, ordered by ID.
 * Managers read projects which they own or manage or which are shared with them, employees only owned or shared ones
 * (see \Hubleto\Erp\RecordManager::prepareReadQuery()).
 *
 * Use GetProject for the details of one project.
 */
class ListProjects extends \Hubleto\Erp\Controllers\ApiController
{
  public bool $restAccessEnabled = true;

  public array $parameters = [
    'isClosed' => ['type' => 'boolean', 'description' => 'Returns only closed (true) or only open (false) projects. All projects if not set.'],
  ];

  /**
   * @return array{status: string, count: int, projects: array}
   */
  public function response(): array
  {
    /** @var ProjectApi */
    $projectApi = $this->getService(ProjectApi::class);

    /** @var Project */
    $mProject = $this->getModel(Project::class);
    $table = $mProject->table;

    $query = $mProject->record->prepareReadQuery(null, 0, [])->orderBy($table . '.id');

    if ($this->router()->isUrlParam('isClosed')) {
      if ($this->router()->urlParamAsBool('isClosed')) {
        $query = $query->where($table . '.is_closed', true);
      } else {
        $query = $query->whereRaw('ifnull(' . $table . '.is_closed, 0) = 0');
      }
    }

    $today = date('Y-m-d');
    $projects = [];
    foreach ($projectApi->loadRecords($mProject, $query, ProjectApi::PROJECT_FIELDS) as $project) {
      $project['isOverdue'] = $projectApi->isOverdue($project['isClosed'], $project['dateDeadline'], $today);
      $projects[] = $project;
    }

    return ['status' => 'success', 'count' => count($projects), 'projects' => $projects];
  }

}
