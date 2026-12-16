<?php

namespace Hubleto\App\Community\Desktop\Controllers\Api;

class SetSidebarGroupCollapsed extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'group' => ['type' => 'string', 'required' => true, 'description' => 'Name of the sidebar group.'],
    'isCollapsed' => ['type' => 'boolean', 'description' => 'TRUE to collapse the group, FALSE to expand it.'],
  ];

  public function renderJson(): array
  {

    $group = $this->router()->urlParamAsString("group");
    $isCollapsed = $this->router()->urlParamAsBool("isCollapsed");

    $sidebarGroupsCollapsed = $this->config()->getAsJson('sidebarGroupsCollapsed') ?? [];
    $sidebarGroupsCollapsed[$group] = $isCollapsed;

    $this->config()->save('sidebarGroupsCollapsed', json_encode($sidebarGroupsCollapsed));

    return [
      "status" => "success",
    ];
  }

}
