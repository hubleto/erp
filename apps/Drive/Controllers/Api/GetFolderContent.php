<?php

namespace Hubleto\App\Community\Drive\Controllers\Api;

use Hubleto\App\Community\Drive\Models\File;
use Hubleto\App\Community\Drive\Models\Folder;

class GetFolderContent extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'folderUid' => ['type' => 'string', 'description' => 'UID of the folder.'],
    'search' => ['type' => 'string', 'description' => 'Text to search in the names of files and folders.'],
  ];

  public function renderJson(): array
  {
    $folderUid = $this->router()->urlParamAsString('folderUid');
    $search = $this->router()->urlParamAsString('search');

    $mFolder = $this->getModel(Folder::class);
    $mFile = $this->getModel(File::class);

    $folder = [];
    $subFolders = [];
    $files = [];

    if (empty($folderUid)) {
      $folder = [
        'name' => 'ROOT'
      ];
      $subFolders = $mFolder->record->whereNull('id_parent_folder')->get()?->toArray();
      $files = $mFile->record->whereLike('name', '%' . $search . '%')->whereNull('id_folder')->get()?->toArray();
    } else {
      $folder = $mFolder->record->with('PARENT_FOLDER')->where('uid', $folderUid)->first()?->toArray();
      $subFolders = $mFolder->record
        ->with('PARENT_FOLDER')
        ->whereHas('PARENT_FOLDER', function ($q) use ($folderUid, $mFolder) {
          $q->where('uid', $folderUid);
        })
        ->get()
        ?->toArray()
      ;
      $files = $mFile->record->whereLike('name', '%' . $search . '%')->where('id_folder', $folder['id'] ?? 0)->get()?->toArray();
    }

    return [
      "folderUid" => $folderUid,
      "folder" => $folder,
      "subFolders" => $subFolders,
      "files" => $files,
    ];
  }
}
