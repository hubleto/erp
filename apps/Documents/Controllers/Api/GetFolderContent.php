<?php

namespace Hubleto\App\Community\Documents\Controllers\Api;

class GetFolderContent extends \Hubleto\Erp\Controllers\ApiController
{
  public function renderJson(): array
  {
    $folderUid = $this->router()->urlParamAsString('folderUid');

    $mFolder = $this->getModel(\Hubleto\App\Community\Documents\Models\Folder::class);
    $mFile = $this->getModel(\Hubleto\App\Community\Documents\Models\File::class);

    if (empty($folderUid) || $folderUid == '_ROOT_') {
      /** @var \Hubleto\App\Community\Documents\Loader $documentsApp */
      $documentsApp = $this->appManager()->getApp(\Hubleto\App\Community\Documents\Loader::class);
      $documentsApp->getOrCreateRootFolder();
      $folderUid = '_ROOT_';
    }

    $folder = $mFolder->record->with('PARENT_FOLDER')->where('uid', $folderUid)->first()?->toArray();
    if (empty($folder)) {
      return [
        "status" => "error",
        "message" => $this->translate('Folder not found.'),
        "folderUid" => $folderUid,
        "folder" => [],
        "subFolders" => [],
        "files" => [],
      ];
    }
    $subFolders = $mFolder->record
      ->with('PARENT_FOLDER')
      ->whereHas('PARENT_FOLDER', function ($q) use ($folderUid, $mFolder) {
        $q->where('uid', $folderUid);
      })
      ->get()
      ->toArray()
    ;
    $files = $mFile->record->where('id_folder', $folder['id'])->get()->toArray();

    return [
      "folderUid" => $folderUid,
      "folder" => $folder,
      "subFolders" => $subFolders,
      "files" => $files,
    ];
  }
}
