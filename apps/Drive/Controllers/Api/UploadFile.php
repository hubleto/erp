<?php

namespace Hubleto\App\Community\Drive\Controllers\Api;

use Exception;
use Hubleto\App\Community\Drive\Models\File;
use Hubleto\App\Community\Drive\Models\Folder;
use Hubleto\Framework\Helper;

class UploadFile extends \Hubleto\Erp\Controllers\ApiController
{
  public function renderJson(): array
  {
    $folderUid = $this->router()->urlParamAsString('folderUid');
    $fileName = $this->router()->urlParamAsString('fileName');
    $fileData = $this->router()->urlParamAsString('fileData');

    if (empty($fileName)) throw new Exception('Filename must not be empty.');
    if (empty($fileData)) throw new Exception('File content must not be empty.');

    if (preg_match('/data:.*;base64,/', $fileData, $m)) {
      $fileData = base64_decode(substr($fileData, strlen($m[0])));
    }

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
    $file = $mFile->record->recordCreate([
      'uid' => $fileUid,
      'id_folder' => $idFolder,
      'name' => $fileName,
      'path' => $filePath,
    ]);

    @file_put_contents($uploadPath . DIRECTORY_SEPARATOR . $fileUid, $fileData);

    return [
      "folderUid" => $folderUid,
      "file" => $file,
      "filePath" => $filePath,
      "fileName" => $fileName,
      "fileSize" => strlen($fileData),
      "success" => true,
    ];
  }
}
