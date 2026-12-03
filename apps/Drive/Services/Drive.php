<?php

namespace Hubleto\App\Community\Drive\Services;

use Hubleto\App\Community\Drive\Models\File;
use Hubleto\App\Community\Drive\Models\Folder;
use Hubleto\Erp\Core;
use Hubleto\Framework\Helper;

class Drive extends Core
{

  public function saveFile(
    string $folderUid,
    string $fileName,
    string $fileData
  ): string {
    $mFolder = $this->getModel(Folder::class);
    $mFile = $this->getModel(File::class);

    if (empty($folderUid)) {
      $idFolder = 0;
    } else {
      $folder = $mFolder->record->where('uid', $folderUid)->first()?->toArray();
      $idFolder = $folder['id'] ?? 0;
    }

    $uploadPath = $this->env()->uploadFolder . DIRECTORY_SEPARATOR . ($folderUid ?? 'ROOT');

    if (!is_dir($uploadPath)) mkdir($uploadPath, 0775);

    $fileUid = Helper::generateUuidV4();
    $filePath = $folderUid . '/' . $fileUid;
    $mFile->record->recordCreate([
      'uid' => $fileUid,
      'id_folder' => $idFolder,
      'name' => $fileName,
      'path' => $filePath,
    ]);

    @file_put_contents($uploadPath . DIRECTORY_SEPARATOR . $fileUid, $fileData);

    return $fileUid;
  }

  public function getFileInfo(
    string $folderUid,
    string $fileUid
  ): array {

    $mFolder = $this->getModel(Folder::class);
    $folder = $mFolder->record->where('uid', $folderUid)->first()?->toArray();

    $idFolder = $folder['id'] ?? 0;

    $mFile = $this->getModel(File::class);
    $file = $mFile->record->where('id_folder', $idFolder)->where('uid', $fileUid)->first()?->toArray();

    return $file;
  }
}