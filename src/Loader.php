<?php declare(strict_types=1);

namespace Hubleto\Erp;


use Hubleto\App\Community\Auth\AuthProvider;
use Hubleto\App\Community\Auth\Controllers\SignIn;
use Hubleto\App\Community\Settings\Models\Company;
use Hubleto\App\Community\Settings\PermissionsManager;
use Hubleto\Framework\DependencyInjection;

// autoloader for Hubleto\App\Custom
spl_autoload_register(function($className) {
  if (strpos($className, 'Hubleto\\App\\Custom\\') === 0) {
    $hubleto = \Hubleto\Erp\Loader::getGlobalApp();
    $className = str_replace('Hubleto\\App\\Custom\\', '', $className);
    $filename = $hubleto->env()->projectFolder . '/src/apps/' . str_replace('\\', '/', $className) . '.php';
    if (is_file($filename)) require($filename);
  }
});

set_exception_handler(function (\Throwable $t) {
  echo "Unknown exception occured: " . $t->getMessage(), "\n", $t->getCode(), $t->getTraceAsString();
});

class Loader extends \Hubleto\Framework\Loader
{

  public string $translationContext = 'Hubleto\\Erp\\Loader';

  /**
   * Class construtor.
   *
   * @param array $config
   * 
   */
  public function __construct(array $config = [])
  {
    parent::__construct($config);

    DependencyInjection::setServiceProviders([
      \Hubleto\Framework\Services\Renderer::class => Renderer::class,
      \Hubleto\Framework\Services\Env::class => Env::class,
      \Hubleto\Framework\Services\Locale::class => Locale::class,

      \Hubleto\Framework\Controllers\NotFound::class => Controllers\NotFound::class,
      \Hubleto\Framework\Controllers\Desktop::class => \Hubleto\App\Community\Desktop\Controllers\Desktop::class,
    ]);

    // Todo: this should be part of the app itself
    DependencyInjection::setServiceProviders([
      \Hubleto\Framework\Services\PermissionsManager::class => PermissionsManager::class,
      \Hubleto\Framework\Services\AuthProvider::class => AuthProvider::class,
      \Hubleto\Framework\Controllers\SignIn::class => SignIn::class,
      \Hubleto\Framework\Models\User::class => \Hubleto\App\Community\Auth\Models\User::class,
      \Hubleto\Framework\Models\Token::class => \Hubleto\App\Community\Auth\Models\Token::class,
    ]);

    // fire an event
    $this->eventManager()->fire('onCoreAfterBootstrap', [$this]);

  }

  /**
   * Init phase after constructing.
   *
   * @return void
   * 
   */
  public function init(): void
  {
    try {
      parent::init();

      date_default_timezone_set($this->locale()->getTimezone());

      // set user language and active company
      $setLanguage = $this->router()->urlParamAsString('set-language');
      $setCompany = $this->router()->urlParamAsInteger('set-company');
      $authProvider = $this->authProvider();

      if ($authProvider->isUserInSession() && $authProvider->getUser()['id_active_company'] <= 0) {
        $mCompany = $this->getModel(Company::class);
        $company = $mCompany->record->first();
        $setCompany = $company->id ?? 0;
      }

      if (
        !empty($setLanguage)
        && !empty(\Hubleto\App\Community\Auth\Models\User::ENUM_LANGUAGES[$setLanguage])
      ) {
        $mUser = $this->getModel(\Hubleto\App\Community\Auth\Models\User::class);
        $mUser->record
          ->where('id', $authProvider->getUserId())
          ->update(['language' => $setLanguage])
        ;
        $authProvider->setUserLanguage($setLanguage);

        $date = date("D, d M Y H:i:s", strtotime('+1 year')) . 'GMT';
        header("Set-Cookie: language={$setLanguage}; EXPIRES{$date};");
        setcookie('incorrectLogin', '1');
        $this->router()->redirectTo('');
      }

      if ($setCompany > 0) {
        $mCompany = $this->getModel(\Hubleto\App\Community\Settings\Models\Company::class);
        $company = $mCompany->record->where('id', $setCompany)->first();

        if ($company) {
          $mUser = $this->getModel(\Hubleto\App\Community\Auth\Models\User::class);
          $mUser->record
            ->where('id', $authProvider->getUserId())
            ->update(['id_active_company' => $setCompany])
          ;
        }
      }

      if (method_exists($authProvider, 'refreshUserInSession')) {
        // the active company may have been changed above using the query builder, bypassing the model
        $authProvider->refreshUserInSession($setCompany > 0);
      } else if ($authProvider->isUserInSession()) {
        $authProvider->updateUserInSession($authProvider->getUserFromDatabase());
      }

      if (strlen($authProvider->getUserLanguage()) !== 2) {
        $authProvider->setUserLanguage('en');
      }

      // add core routes
      $this->router()->get([
        '/^api\/get-info-for-form-user\/?$/' => Api\GetInfoForFormUser::class,
        '/^api\/get-users\/?$/' => Api\GetUsers::class,
        '/^api\/get-locale\/?$/' => Api\GetLocale::class,
        '/^api\/log-javascript-error\/?$/' => Api\LogJavascriptError::class,
        '/^api\/dictionary\/?$/' => Api\Dictionary::class,
        '/^api\/get-chart-data\/?$/' => Api\GetTemplateChartData::class,
        '/^api\/get-table-columns-customize\/?$/' => Api\GetTableColumnsCustomize::class,
        '/^api\/save-table-columns-customize\/?$/' => Api\SaveTableColumnsCustomize::class,
        '/^api\/reset-table-columns-customize\/?$/' => Api\ResetTableColumnsCustomize::class,
        '/^api\/table-export-csv\/?$/' => Api\TableExportCsv::class,
        '/^api\/table-import-csv\/?$/' => Api\TableImportCsv::class,
        '/^api\/search\/?$/' => Api\Search::class,
      ]);

      // fire an event
      $this->eventManager()->fire('onCoreAfterInit', [$this]);
    } catch (\Exception $e) {
      echo "HUBLETO INIT failed: [".get_class($e)."] ".$e->getMessage() . "\n";
      echo $e->getTraceAsString() . "\n";
      exit;
    }
  }

}
