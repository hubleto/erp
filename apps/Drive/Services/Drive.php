<?php

namespace Hubleto\App\Community\Drive\Services;

use Hubleto\App\Community\Drive\Models\File;
use Hubleto\App\Community\Drive\Models\Folder;
use Hubleto\Erp\Core;
use Hubleto\Framework\Helper;

class Drive extends Core
{

  public function getUploadFolder(): string
  {
    $uploadFolder = $this->env()->uploadFolder . DIRECTORY_SEPARATOR . '.drive';
    if (!is_dir($uploadFolder)) mkdir($uploadFolder, 0775);
    return $uploadFolder;
  }

  public function getFilePath(string $folderUid, string $fileUid): string
  {
    return
      '.drive/'
      . ($folderUid ?? '')
      . '/'
      . ($fileUid ?? '')
    ;
  }

  public function getSystemFilePath(string $folderUid, string $fileUid): string
  {
    return
      $this->getUploadFolder()
      . DIRECTORY_SEPARATOR
      . ($folderUid ?? '')
      . DIRECTORY_SEPARATOR
      . ($fileUid ?? '')
    ;
  }

  public function saveFile(string $folderUid, string $fileName, string $fileData): string
  {
    $mFolder = $this->getModel(Folder::class);
    $mFile = $this->getModel(File::class);

    if (empty($folderUid)) {
      $idFolder = 0;
    } else {
      $folder = $mFolder->record->where('uid', $folderUid)->first()?->toArray();
      $idFolder = $folder['id'] ?? 0;
    }

    $uploadPath = $this->getUploadFolder() . DIRECTORY_SEPARATOR . ($folderUid ?? '');

    if (!is_dir($uploadPath)) mkdir($uploadPath, 0775);

    $fileUid = Helper::generateUuidV4();

    $mFile->record->recordCreate([
      'uid' => $fileUid,
      'id_folder' => $idFolder,
      'name' => $fileName,
      'path' => $this->getFilePath($folderUid, $fileUid),
    ]);

    @file_put_contents($this->getSystemFilePath($folderUid, $fileUid), $fileData);

    return $fileUid;
  }

  public function fileExists(string $folderUid, string $fileUid): bool
  {
    $info = $this->getFileInfo($folderUid, $fileUid);
    return $info['fileExists'] ?? false;
  }

  public function getFileInfo(string $folderUid, string $fileUid): array
  {

    $mFolder = $this->getModel(Folder::class);
    $folder = $mFolder->record->where('uid', $folderUid)->first()?->toArray();

    $idFolder = $folder['id'] ?? 0;
    $folderUid = $folder['uid'] ?? '';

    $mFile = $this->getModel(File::class);
    $fileQuery = $mFile->record->where('uid', $fileUid);
    if ($idFolder == 0) $fileQuery->whereNull('id_folder');
    else $fileQuery->where('id_folder', $idFolder);

    $file = $fileQuery->first()?->toArray();

    $fileUid = $file['uid'] ?? '';
    $fileName = $file['name'] ?? '';
    $filePath = $file['path'] ?? '';
    $isPublic = (bool) ($file['is_public'] ?? false);

    if (
      !empty($fileUid)
      && !empty($filePath)
      && is_file($this->getSystemFilePath($folderUid, $fileUid))
    ) {
      $fileExists = true;
    } else {
      $fileExists = false;
    }

    $fullFilePath = $this->getSystemFilePath($folderUid, $fileUid);

    return [
      'fileExists' => $fileExists,
      'folderUid' => $folderUid,
      'uid' => $fileUid,
      'name' => $fileName,
      'path' => $filePath,
      'fullPath' => $fullFilePath,
      'size' => @filesize($fullFilePath) ?? 0,
      'mimeType' => @mime_content_type($fullFilePath) ?? '',
      'downloadUrl' => $isPublic || $this->authProvider()->isUserInSession() ? $this->env()->projectUrl . '/drive/download?f=' . $folderUid . ':' . $fileUid : '',
    ];
  }

  public function getFileContent(string $folderUid, string $fileUid): string
  {
    $info = $this->getFileInfo($folderUid, $fileUid);
    return $info['fileExists'] ? @file_get_contents($info['fullPath']) : '';
  }

}