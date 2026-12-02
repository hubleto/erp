<?php

namespace Hubleto\App\Community\Settings\Controllers;

use Hubleto\App\Community\Settings\Models\Currency;

/**
 * Form to edit localization settings of the whole project: locale code, default timezone,
 * default currency, date formats and number separators.
 *
 * The values are stored in the `config` table under the `locale/*` paths using
 * ConfigManager::save(). These are exactly the paths that \Hubleto\Framework\Services\Locale
 * reads its settings from (getIsoCode(), getTimezone(), getDateShortFormat(), ...), so the
 * new values are effective immediately after saving.
 *
 * Note: time format and datetime format are hard-coded in Locale and cannot be configured.
 */
class Localization extends \Hubleto\Erp\Controller
{

  /** Form field => config path (see \Hubleto\Framework\Services\Locale). */
  protected const CONFIG_PATHS = [
    'isoCode' => 'locale/isoCode',
    'timezone' => 'locale/timezone',
    'currencyIsoCode' => 'locale/currencyIsoCode',
    'currencySymbol' => 'locale/currencySymbol',
    'dateShort' => 'locale/dateShort',
    'dateLong' => 'locale/dateLong',
    'decimalsSeparator' => 'locale/decimalsSeparator',
    'thousandsSeparator' => 'locale/thousandsSeparator',
  ];

  /** Suggestions for the short and long date format (PHP date() syntax). */
  protected const DATE_SHORT_PRESETS = ['Y-m-d', 'd.m.Y', 'j.n.Y', 'j. n. Y', 'd/m/Y', 'm/d/Y', 'd-m-Y'];
  protected const DATE_LONG_PRESETS = ['jS F Y', 'j. F Y', 'F j, Y', 'l, j F Y', 'j M Y'];

  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'settings', 'content' => $this->translate('Settings') ],
      [ 'url' => 'settings/localization', 'content' => $this->translate('Localization') ],
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();

    $this->setView('@Hubleto:App:Community:Settings/Localization.twig');

    // parent::prepareView() returns silently when the user has no access to the Settings app.
    // Make sure that nothing gets saved in such case (setView() renders "access forbidden").
    if (!$this->activeUserHasPermission()) return;

    $current = $this->getCurrentValues();

    $decimalsSeparators = $this->getDecimalsSeparatorOptions($current['decimalsSeparator']);
    $thousandsSeparators = $this->getThousandsSeparatorOptions($current['thousandsSeparator']);
    $timezones = $this->getAvailableTimezones($current['timezone']);

    $errors = [];
    $saved = false;

    // form values; the separators are represented by tokens (see get*SeparatorOptions())
    $form = $current;
    $form['decimalsSeparator'] = $this->separatorToken($decimalsSeparators, $current['decimalsSeparator']);
    $form['thousandsSeparator'] = $this->separatorToken($thousandsSeparators, $current['thousandsSeparator']);

    if ($this->router()->urlParamAsBool('submitted', false)) {
      $form = $this->readForm();
      [$settings, $errors] = $this->validate($form, $timezones, $decimalsSeparators, $thousandsSeparators);

      if (count($errors) == 0) {
        if ($this->saveSettings($settings)) {
          $saved = true;
          $current = $this->getCurrentValues(); // re-read what is effective now
          $form = array_merge($current, [
            'decimalsSeparator' => $this->separatorToken($decimalsSeparators, $current['decimalsSeparator']),
            'thousandsSeparator' => $this->separatorToken($thousandsSeparators, $current['thousandsSeparator']),
          ]);
        } else {
          $errors['_form'] = $this->translate('Localization settings could not be saved. Please try again or check the log.');
        }
      }
    }

    // groups for <optgroup>, e.g. 'Europe' => ['Europe/Bratislava', ...]
    $timezoneGroups = [];
    foreach ($timezones as $timezone) {
      $timezoneGroups[str_contains($timezone, '/') ? explode('/', $timezone)[0] : $this->translate('Other')][] = $timezone;
    }

    $this->viewParams['form'] = $form;
    $this->viewParams['errors'] = $errors;
    $this->viewParams['saved'] = $saved;
    $this->viewParams['timezoneGroups'] = $timezoneGroups;
    $this->viewParams['timezoneSelected'] = in_array($form['timezone'], $timezones, true);
    $this->viewParams['currencies'] = $this->getAvailableCurrencies($current['currencyIsoCode'], $current['currencySymbol']);
    $this->viewParams['decimalsSeparators'] = $decimalsSeparators;
    $this->viewParams['thousandsSeparators'] = $thousandsSeparators;
    $this->viewParams['dateShortPresets'] = self::DATE_SHORT_PRESETS;
    $this->viewParams['dateLongPresets'] = self::DATE_LONG_PRESETS;
    $this->viewParams['fixedFormats'] = [
      'time' => $this->locale()->getTimeFormat(),
      'datetime' => $this->locale()->getDatetimeFormat(),
    ];
  }

  /**
   * Localization settings as they are effective now.
   *
   * @return array<string, string>
   */
  protected function getCurrentValues(): array
  {
    $locale = $this->locale();

    return [
      'isoCode' => $locale->getIsoCode(),
      // Not $locale->getTimezone(): it prefers the timezone of the signed-in user,
      // while this form edits the project-wide default.
      'timezone' => $this->config()->getAsString('locale/timezone', 'Europe/London'),
      'currencyIsoCode' => $locale->getCurrencyIsoCode(),
      'currencySymbol' => $locale->getCurrencySymbol(),
      'dateShort' => $locale->getDateShortFormat(),
      'dateLong' => $locale->getDateLongFormat(),
      'decimalsSeparator' => $locale->getDecimalsSeparator(),
      'thousandsSeparator' => $locale->getThousandsSeparator(),
    ];
  }

  /**
   * Reads submitted values (nothing is validated here).
   *
   * @return array<string, string>
   */
  protected function readForm(): array
  {
    $form = [];
    foreach (array_keys(self::CONFIG_PATHS) as $name) {
      $form[$name] = trim($this->router()->urlParamAsString($name, ''));
    }

    return $form;
  }

  /**
   * Validates submitted values.
   *
   * @return array{0: array<string, string>, 1: array<string, string>} [values to store, errors by field]
   */
  protected function validate(
    array $form,
    array $timezones,
    array $decimalsSeparators,
    array $thousandsSeparators
  ): array {
    $settings = [];
    $errors = [];

    // locale code: "sk" or "sk-SK"
    $isoCode = str_replace('_', '-', $form['isoCode']);
    if (preg_match('/^([a-z]{2,3})(?:-([a-z]{2}))?$/i', $isoCode, $m) === 1) {
      $settings['isoCode'] = strtolower($m[1]) . (isset($m[2]) ? '-' . strtoupper($m[2]) : '');
    } else {
      $errors['isoCode'] = $this->translate('Enter a language, optionally followed by a region, e.g. en-GB or sk-SK.');
    }

    // timezone
    if (in_array($form['timezone'], $timezones, true)) {
      $settings['timezone'] = $form['timezone'];
    } else {
      $errors['timezone'] = $this->translate('Select a timezone from the list.');
    }

    // currency
    $currencyIsoCode = strtoupper($form['currencyIsoCode']);
    if (preg_match('/^[A-Z]{3}$/', $currencyIsoCode) === 1) {
      $settings['currencyIsoCode'] = $currencyIsoCode;
    } else {
      $errors['currencyIsoCode'] = $this->translate('Select a currency.');
    }

    if ($form['currencySymbol'] !== '' && mb_strlen($form['currencySymbol']) <= 8 && $this->isPrintable($form['currencySymbol'])) {
      $settings['currencySymbol'] = $form['currencySymbol'];
    } else {
      $errors['currencySymbol'] = $this->translate('Enter a currency symbol (up to 8 characters).');
    }

    // date formats (PHP date() syntax)
    foreach (['dateShort', 'dateLong'] as $name) {
      if ($this->isDateFormat($form[$name])) {
        $settings[$name] = $form[$name];
      } else {
        $errors[$name] = $this->translate('Enter a valid date format that shows the date, e.g. d.m.Y (up to 40 characters).');
      }
    }

    // number separators
    $decimals = $this->separatorChar($decimalsSeparators, $form['decimalsSeparator']);
    $thousands = $this->separatorChar($thousandsSeparators, $form['thousandsSeparator']);

    if ($decimals === null) {
      $errors['decimalsSeparator'] = $this->translate('Select a decimals separator.');
    } else {
      $settings['decimalsSeparator'] = $decimals;
    }

    if ($thousands === null) {
      $errors['thousandsSeparator'] = $this->translate('Select a thousands separator.');
    } else {
      $settings['thousandsSeparator'] = $thousands;
    }

    if ($decimals !== null && $thousands !== null && $decimals === $thousands) {
      $errors['thousandsSeparator'] = $this->translate('Thousands separator must differ from the decimals separator.');
    }

    return [$settings, $errors];
  }

  /**
   * Stores settings into config (table `config`), all or nothing.
   *
   * ConfigManager::save() silently ignores database errors, therefore the stored values are
   * read back and compared before the transaction is committed.
   *
   * @param array<string, string> $settings Form field => value
   * @return bool TRUE if all values were stored
   */
  protected function saveSettings(array $settings): bool
  {
    $db = $this->db();

    try {
      $db->startTransaction();

      foreach ($settings as $name => $value) {
        $this->config()->save(self::CONFIG_PATHS[$name], (string) $value);
      }

      $stored = [];
      foreach ($db->fetchAll("select `path`, `value` from `config` where `path` like :path", ['path' => 'locale/%']) as $row) {
        $stored[$row['path']] = (string) $row['value'];
      }

      foreach ($settings as $name => $value) {
        if (($stored[self::CONFIG_PATHS[$name]] ?? null) !== (string) $value) {
          throw new \RuntimeException('Value of ' . self::CONFIG_PATHS[$name] . ' was not stored.');
        }
      }

      $db->commit();

      return true;
    } catch (\Throwable $e) {
      try {
        $db->rollback();
      } catch (\Throwable $ignored) {
        // nothing more to do
      }
      $this->logger()->error('Saving localization settings failed: ' . $e->getMessage());

      return false;
    }
  }

  /**
   * Timezones that can be selected: those known to Hubleto and, at the same time, to PHP
   * (an unknown timezone would break date_default_timezone_set()). The currently configured
   * timezone is always included, so that opening and saving the form does not change it.
   *
   * @return string[]
   */
  protected function getAvailableTimezones(string $currentTimezone): array
  {
    $knownToPhp = array_flip(\DateTimeZone::listIdentifiers());

    $timezones = array_values(array_unique(array_filter(
      $this->locale()->getTimezones(),
      fn ($timezone) => isset($knownToPhp[$timezone])
    )));

    if (isset($knownToPhp[$currentTimezone]) && !in_array($currentTimezone, $timezones, true)) {
      $timezones[] = $currentTimezone;
    }

    return $timezones;
  }

  /**
   * Currencies defined in Settings > Currencies. The currently configured one is always included.
   *
   * @return array<int, array{code: string, name: string, symbol: string}>
   */
  protected function getAvailableCurrencies(string $currentCode, string $currentSymbol): array
  {
    $currencies = [];

    try {
      /** @var Currency $mCurrency */
      $mCurrency = $this->getModel(Currency::class);
      foreach ($mCurrency->record->orderBy('code')->get()->toArray() as $currency) {
        $code = strtoupper(trim((string) ($currency['code'] ?? '')));
        if ($code === '' || isset($currencies[$code])) continue;
        $currencies[$code] = [
          'code' => $code,
          'name' => trim((string) ($currency['name'] ?? '')),
          'symbol' => (string) ($currency['symbol'] ?? ''),
        ];
      }
    } catch (\Throwable $e) {
      $this->logger()->warning('Could not load currencies: ' . $e->getMessage());
    }

    if (!isset($currencies[$currentCode])) {
      $currencies[$currentCode] = ['code' => $currentCode, 'name' => '', 'symbol' => $currentSymbol];
    }

    return array_values($currencies);
  }

  /**
   * Decimals separators that can be selected: token => [character, label].
   * Tokens (not characters) are submitted, because a separator may be a plain space.
   *
   * @return array<string, array{0: string, 1: string}>
   */
  protected function getDecimalsSeparatorOptions(string $currentChar): array
  {
    return $this->withCurrentSeparator([
      'dot' => ['.', $this->translate('Dot') . ' (.)'],
      'comma' => [',', $this->translate('Comma') . ' (,)'],
    ], $currentChar);
  }

  /**
   * @return array<string, array{0: string, 1: string}>
   */
  protected function getThousandsSeparatorOptions(string $currentChar): array
  {
    return $this->withCurrentSeparator([
      'space' => [' ', $this->translate('Space')],
      'nbsp' => ["\u{00A0}", $this->translate('Non-breaking space')],
      'comma' => [',', $this->translate('Comma') . ' (,)'],
      'dot' => ['.', $this->translate('Dot') . ' (.)'],
      'apostrophe' => ["'", $this->translate('Apostrophe') . " (')"],
      'none' => ['', $this->translate('None')],
    ], $currentChar);
  }

  /**
   * If the configured separator is not among the standard ones (e.g. it was set directly in config),
   * it is offered as an extra option, so that saving the form does not overwrite it unintentionally.
   *
   * @param array<string, array{0: string, 1: string}> $options
   * @return array<string, array{0: string, 1: string}>
   */
  protected function withCurrentSeparator(array $options, string $currentChar): array
  {
    foreach ($options as [$char]) {
      if ($char === $currentChar) return $options;
    }

    $options['current'] = [$currentChar, $this->translate('Current value') . ' (' . $currentChar . ')'];

    return $options;
  }

  /**
   * Token of the separator character, or NULL if there is none.
   *
   * @param array<string, array{0: string, 1: string}> $options
   */
  protected function separatorToken(array $options, string $char): ?string
  {
    foreach ($options as $token => [$optionChar]) {
      if ($optionChar === $char) return (string) $token;
    }

    return null;
  }

  /**
   * Separator character for a submitted token, or NULL if the token is not valid.
   *
   * @param array<string, array{0: string, 1: string}> $options
   */
  protected function separatorChar(array $options, string $token): ?string
  {
    return isset($options[$token]) ? $options[$token][0] : null;
  }

  /**
   * TRUE if the string is a usable date format (PHP date() syntax).
   *
   * Besides being short and printable, the format must render differently for different dates
   * (a format without any date character, e.g. "e", would show the same text for every date) and the
   * result must be printable (PHP renders a trailing backslash as a NUL character).
   */
  protected function isDateFormat(string $format): bool
  {
    if ($format === '' || mb_strlen($format) > 40 || !$this->isPrintable($format)) return false;

    $first = date($format, mktime(14, 5, 9, 3, 25, 2026));
    $second = date($format, mktime(8, 41, 52, 11, 2, 2027));

    return $first !== $second && $this->isPrintable($first) && $this->isPrintable($second);
  }

  /**
   * TRUE if the string is not empty and has no control or other non-printable characters.
   */
  protected function isPrintable(string $string): bool
  {
    return preg_match('/^[^\p{C}]+$/u', $string) === 1;
  }

}
