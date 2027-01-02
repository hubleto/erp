<?php

$config['release'] = trim(@file_get_contents('release')) ?? '';

ini_set('display_errors', 1);
ini_set("error_reporting", E_ALL ^ E_DEPRECATED);

$config['sessionSalt'] = '{{ sessionSalt }}';

$config['accountUid'] = '{{ accountUid }}';
$config['accountFullName'] = '{{ accountFullName }}';

// dirs

$config['projectFolder'] = __DIR__;
$config['releaseFolder'] = "{{ releaseFolder }}";
$config['logFolder'] = __DIR__ . '/log';
$config['uploadFolder'] = __DIR__ . '/upload';

// urls
$config['rewriteBase'] = "{{ rewriteBase }}";
$config['projectUrl'] = '{{ projectUrl }}';
$config['uploadUrl'] = '{{ projectUrl }}/upload';
$config['assetsUrl'] = '{{ assetsUrl }}';
$config['assetsCompiledUrl'] = '{{ assetsUrl }}/compiled';
$config['assetsThemesUrl'] = '{{ assetsUrl }}/css/themes';

// If assets are served from the vendor folder, the web root is the project folder. In this case prefer
// the files in public/assets, because they may include locally compiled external and custom apps.
if (str_contains($config['assetsUrl'], '/vendor/hubleto/assets')) {
  if (is_dir(__DIR__ . '/public/assets/compiled')) $config['assetsCompiledUrl'] = '{{ projectUrl }}/public/assets/compiled';
  if (is_dir(__DIR__ . '/public/assets/css/themes')) $config['assetsThemesUrl'] = '{{ projectUrl }}/public/assets/css/themes';
}

// sanitize dirs and urls based on used release
$config['releaseFolder'] = str_replace('__RELEASE__', $config['release'], $config['releaseFolder']);
$config['assetsUrl'] = str_replace('__RELEASE__', $config['release'], $config['assetsUrl']);
$config['assetsCompiledUrl'] = str_replace('__RELEASE__', $config['release'], $config['assetsCompiledUrl']);
$config['assetsThemesUrl'] = str_replace('__RELEASE__', $config['release'], $config['assetsThemesUrl']);

// db
$config['db_host'] = '{{ dbHost }}';
$config['db_user'] = '{{ dbUser }}';
$config['db_password'] = '{{ dbPassword }}';
$config['db_name'] = '{{ dbName }}';
$config['db_codepage'] = 'utf8mb4';
$config['global_table_prefix'] = '';

// smtp
$config['smtpHost'] = '{{ smtpHost }}';
$config['smtpPort'] = '{{ smtpPort }}';
$config['smtpEncryption'] = '{{ smtpEncryption }}';
$config['smtpLogin'] = '{{ smtpLogin }}';
$config['smtpPassword'] = '{{ smtpPassword }}';

// second authentication step: 6-digit code sent to user's email after entering the password
// $config['twoFactorEnabled'] = true;
// $config['twoFactorCodeValidMinutes'] = 10;
// $config['twoFactorMaxAttempts'] = 5;
// $config['twoFactorResendCooldown'] = 60;

// misc
$config['develMode'] = TRUE;
$config['language'] = '{{ language }}';
$config['appRepositories'] = [
];
