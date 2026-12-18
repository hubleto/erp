<?php

namespace Hubleto\App\Community\Documents;

use Dompdf\Dompdf;
use Dompdf\Options;

use Hubleto\App\Community\Documents\Models\Template;
use Hubleto\Framework\Helper;

class Generator extends \Hubleto\Erp\Core
{

  /**
   * [Description for renderTemplate]
   *
   * @param string $model
   * @param int $idTemplate
   * @param array $vars
   *
   * @return string
   *
   */
  public function renderTemplate(string $model, int $idTemplate, array $vars): string
  {

    /** @var Template */
    $mTemplate = $this->getService(Template::class);
    $template = $mTemplate->record->prepareReadQuery()->where('documents_templates.id', $idTemplate)->first();
    if ($template) {
      $templateContent = $template->content;
    } else {
      /** @var Hubleto\Erp\Model */
      $mObj = $this->getModel($model);

      $templateContent = $mObj->getDocumentDefaultTemplate($vars);
    }

    $vars['defaultStyle'] = "
      <meta http-equiv='Content-Type' content='text/html; charset=utf-8' />
      <head>
        <style>
          @font-face {
            font-family: 'Gabarito';
            font-style: normal;
            font-weight: normal;
            src: url('{$this->env()->assetsUrl}/fonts/Gabarito/Gabarito-VariableFont_wght.ttf') format('truetype');
          }

          @font-face {
            font-family: 'Gabarito';
            font-style: normal;
            font-weight: bold;
            src: url('{$this->env()->assetsUrl}/fonts/Gabarito/Gabarito-VariableFont_wght.ttf') format('truetype');
          }

          * { font-family: 'Gabarito'; font-size: '10pt' }
        </style>
      </head>
    ";

    $twigTemplate = $this->renderer()->getTwig()->createTemplate($templateContent);
    return $twigTemplate->render($vars);
  }

  /**
   * [Description for getPreviewHtml]
   *
   * @param string $model
   * @param int $recordId
   * @param int $idTemplate
   *
   * @return string
   *
   */
  public function getPreviewHtml(string $model, int $recordId, int $idTemplate): string
  {
    $vars = $this->getPreviewVars($model, $recordId);

    // /** @var Template */
    // $mTemplate = $this->getService(Template::class);

    // $template = $mTemplate->record->prepareReadQuery()->where('documents_templates.id', $idTemplate)->first();
    // if (!$template) throw new \Exception('Template was not found.');

    return $this->renderTemplate($model, $idTemplate, $vars);

  }

  /**
   * [Description for getPreviewVars]
   *
   * @param string $model
   * @param int $recordId
   *
   * @return array
   *
   */
  public function getPreviewVars(string $model, int $recordId): array
  {
    /** @var Hubleto\Erp\Model */
    $mObj = $this->getModel($model);

    $vars = $mObj->getDocumentPreviewVars($recordId);

    $vars['hubleto'] = $this;
    $vars['user'] = $this->authProvider()->getUser();
    $vars['now'] = new \DateTimeImmutable()->format('Y-m-d H:i:s');

    return $vars;

  }

  /**
   * [Description for generatePdf]
   *
   * @param string $model
   * @param int $recordId
   * @param string $documentName
   *
   * @return array
   *
   */
  public function generatePdf(string $model, int $recordId, string $documentName): array
  {
    /** @var Hubleto\ErpModel */
    $mObj = $this->getService($model);

    $record = $mObj->record->prepareReadQuery()->where($mObj->table . '.id', $recordId)->first();
    if (!$record) throw new \Exception($this->translate('Record to generate PDF from was not found.'));

    $mTemplate = $this->getService(Template::class);
    $template = $mTemplate->record->prepareReadQuery()->where('documents_templates.id', $record->id_template)->first();
    if (!$template) throw new \Exception($this->translate('Template was not found.'));

    $vars = $this->getPreviewVars($model, $recordId);

    $outputFilename = Helper::str2url($documentName) . '-' . new \DateTimeImmutable()->format('Ymd-His') . '.pdf';

    $idDocument = $this->createPdfDocumentFromTemplate(
      $documentName,
      $model,
      $recordId,
      $template->id,
      $outputFilename,
      $vars
    );

    $mObj->record->find($recordId)->update([ 'pdf' => $outputFilename, 'id_document' => $idDocument ]);

    return [$idDocument, $outputFilename];
  }

  /**
   * Generates PDF document from template and returns ID of the generated document.
   *
   * @param string $documentName
   * @param string $model Model (full class name) which the document is related to.
   * @param int $recordId ID of the record in the model.
   * @param int $idTemplate ID of template to be used for generating the document.
   * @param string $outputFilename Name of the file to be generated.
   * @param array $vars Variable values to be replaced in template.
   * @param bool $createDocumentEntry If true, the file is stored as a new version of a document of the record.
   * @param bool $matchDocumentName If true, the version is added to the document of the record with the name $documentName
   *   (a new document is created if there is none), otherwise to any document of the record.
   * @param string $versionNotes Notes of the created version.
   *
   * @return int ID of generated document (0 if $createDocumentEntry == false)
   *
   */
  public function generatePdfDocumentFromTemplate(
    string $documentName,
    string $model,
    int $recordId,
    int $idTemplate,
    string $outputFilename,
    array $vars,
    bool $createDocumentEntry = false,
    bool $matchDocumentName = false,
    string $versionNotes = ''
  ): int
  {
    $pdfGeneratorEndpoint = $this->config()->getAsString('pdfGeneratorEndpoint');

    $vars['PDF_EXPORT'] = true;
    $htmlString = $this->renderTemplate($model, $idTemplate, $vars);
    $pdfString = '';

    if (!empty($pdfGeneratorEndpoint)) {
      try {
        $ch = curl_init($pdfGeneratorEndpoint);
        $payload = json_encode(['html' => $htmlString]);
        curl_setopt( $ch, CURLOPT_POSTFIELDS, $payload );
        curl_setopt( $ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json']);
        curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
        $pdfString = curl_exec($ch);
        $error = curl_error($ch);
        // curl_close($ch);

        if (!empty($error)) throw new \Exception($error);
      } catch (\Throwable $e) {
        throw new \Exception($this->translate('Error occured while generating PDF.') . ' ' . $e->getMessage());
      }
    } else {
      $options = new Options();
      // $options->setDebugPng(true);
      $options->setChroot([$this->env()->uploadFolder]);

      // replace all remote URLs to file URLs (to load images from uploads folder)
      $htmlString = preg_replace_callback('/(src|href)=["\'](' . preg_quote($this->env()->uploadUrl, '/') . '\/(.*?)["\'])/i', function($matches) {
        $filePath = $this->env()->uploadFolder . '/' . $matches[3];
        if (file_exists($filePath)) {
          return $matches[1] . '="file://' . str_replace('\\', '/', $filePath) . '"';
        } else {
          return $matches[0];
        }
      }, $htmlString);

      $dompdf = new Dompdf($options);
      $dompdf->loadHtml($htmlString, 'UTF-8');
      $dompdf->setPaper('A4');
      $dompdf->render();

      $pdfString = $dompdf->output();
    }

    @file_put_contents(
      $this->env()->uploadFolder . '/' . $outputFilename,
      $pdfString
    );

    if ($createDocumentEntry) {
      /** @var Document */
      $mDocument = $this->getModel(Models\Document::class);

      /** @var Version */
      $mVersion = $this->getModel(Models\Version::class);

      $documentQuery = $mDocument->record
        ->where('model', $model)
        ->where('record_id', $recordId);
      if ($matchDocumentName) $documentQuery = $documentQuery->where('name', $documentName);
      $document = $documentQuery->first();

      if ($document) {
        $idDocument = $document->id;
      } else {
        $idDocument = $mDocument->record->recordCreate([
          'model' => $model,
          'record_id' => $recordId,
          'name' => $documentName,
          'id_created_by' => $this->authProvider()->getUserId(),
          'created_on' => date("Y-m-d H:i:s"),
        ])['id'] ?? 0;
      }

      $version = $mVersion->record->recordCreate([
        'id_document' => $idDocument,
        'name' => $outputFilename,
        'file' => $outputFilename,
        'notes' => $versionNotes,
        'id_created_by' => $this->authProvider()->getUserId(),
        'created_on' => date("Y-m-d H:i:s"),
      ]);

      return $idDocument;
    } else {
      return 0;
    }
  }

  /**
   * Shorthand for generatePdfDocumentFromTemplate with $createDocumentEntry set to true.
   *
   * @param string $documentName
   * @param string $model
   * @param int $recordId
   * @param int $idTemplate
   * @param string $outputFilename
   * @param array $vars
   *
   * @return int
   *
   */
  public function createPdfDocumentFromTemplate(
    string $documentName,
    string $model,
    int $recordId,
    int $idTemplate,
    string $outputFilename,
    array $vars
  ): int
  {
    return $this->generatePdfDocumentFromTemplate(
      $documentName,
      $model,
      $recordId,
      $idTemplate,
      $outputFilename,
      $vars,
      true
    );
  }
}