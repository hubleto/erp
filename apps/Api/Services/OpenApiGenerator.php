<?php declare(strict_types=1);

namespace Hubleto\App\Community\Api\Services;

/**
 * Builds the OpenAPI 3.1 description of the API (route `api/openapi`, see Controllers\OpenApi).
 * The description contains `api/call` and `api/openapi`. Each API controller given to generate() is one variant (`oneOf`)
 * of the request body of `api/call`, because all controllers share this one path. Parameters of a controller (`vars`)
 * are taken from its declaration (ApiController::$parameters).
 * Texts are in English only, the description is returned to external callers.
 */
class OpenApiGenerator extends \Hubleto\Erp\Core
{

  /** Version of the OpenAPI specification used. */
  public const OPENAPI_VERSION = '3.1.0';

  /** Version of the API described. Increase it when `api/call` changes incompatibly. */
  public const API_VERSION = '1.0.0';

  /**
   * Returns the OpenAPI description of the API for the given API controllers.
   *
   * @param array<int, array{app: string, controller: string}> $endpoints API controllers, e.g. those permitted for an API key (see Controllers\OpenApi).
   *
   * @return array OpenAPI document, to be encoded as JSON.
   */
  public function generate(array $endpoints): array
  {
    /** @var Validator */
    $validator = $this->getService(Validator::class);

    $isOAuthConfigured = $this->getService(\Hubleto\App\Community\Auth\Services\OAuthJwksProvider::class)->isConfigured();

    $schemas = [
      'Error' => [
        'type' => 'object',
        'required' => ['status', 'error', 'requestId'],
        'properties' => [
          'status' => ['type' => 'string', 'const' => 'error'],
          'error' => ['type' => 'string', 'description' => 'Reason of the error, in English.'],
          'requestId' => ['type' => 'string', 'description' => 'ID of the call in the usage log, the same as the header X-Request-Id.'],
        ],
      ],
    ];

    $callVariants = [];
    $callExamples = [];

    foreach ($endpoints as $endpoint) {
      $className = $validator->getFullControllerClassName($endpoint['app'], $endpoint['controller']);
      $schemaName = str_replace('\\', '.', $endpoint['app']) . '.' . $endpoint['controller'];
      $parameters = $this->getControllerParameters($className);

      $vars = ['type' => 'object', 'description' => 'Parameters of the controller.', 'properties' => new \stdClass()];
      $exampleVars = [];
      if (count($parameters['properties']) > 0) {
        $vars['properties'] = $parameters['properties'];
      }
      if (count($parameters['required']) > 0) {
        $vars['required'] = $parameters['required'];
        foreach ($parameters['required'] as $name) {
          $exampleVars[$name] = $this->getExampleValue((array) $parameters['properties'][$name]);
        }
      }

      $schemas[$schemaName] = array_filter([
        'type' => 'object',
        'description' => $this->getControllerSummary($className),
        'required' => count($parameters['required']) > 0 ? ['app', 'controller', 'vars'] : ['app', 'controller'],
        'properties' => [
          'app' => ['type' => 'string', 'const' => $endpoint['app']],
          'controller' => ['type' => 'string', 'const' => $endpoint['controller']],
          'vars' => $vars,
        ],
      ], fn($value) => $value !== ''); // no empty description

      $callVariants[] = ['$ref' => '#/components/schemas/' . $schemaName];
      $callExamples[$schemaName] = [
        'summary' => $endpoint['controller'],
        'value' => ['app' => $endpoint['app'], 'controller' => $endpoint['controller'], 'vars' => count($exampleVars) > 0 ? $exampleVars : new \stdClass()],
      ];
    }

    $security = [['apiKey' => []]];
    $securitySchemes = [
      'apiKey' => ['type' => 'apiKey', 'in' => 'header', 'name' => 'X-Api-Key'],
    ];

    if ($isOAuthConfigured) {
      $security = [['apiKey' => [], 'oauth' => []]];
      $securitySchemes['oauth'] = [
        'type' => 'http',
        'scheme' => 'bearer',
        'bearerFormat' => 'JWT',
        'description' => 'Access token issued by the OAuth server configured in Hubleto.',
      ];
    }

    $callRequestBody = count($callVariants) > 0
      ? ['oneOf' => $callVariants]
      : ['type' => 'object', 'description' => 'The API key has no permitted API controllers.']
    ;

    return [
      'openapi' => self::OPENAPI_VERSION,
      'info' => [
        'title' => 'Hubleto API',
        'version' => self::API_VERSION,
        'description' => 'API controllers that the API key may call. All calls are POST requests over HTTPS, with the API key in the header X-Api-Key.',
      ],
      'servers' => [['url' => rtrim($this->env()->projectUrl, '/')]],
      'security' => $security,
      'paths' => [
        '/api/call' => [
          'post' => [
            'operationId' => 'call',
            'summary' => 'Runs an API controller on behalf of the user of the API key.',
            'requestBody' => [
              'required' => true,
              'content' => ['application/json' => ['schema' => $callRequestBody, 'examples' => count($callExamples) > 0 ? $callExamples : new \stdClass()]],
            ],
            'responses' => $this->getResponses(
              ['type' => 'object', 'description' => 'Response of the API controller.'],
              [400, 401, 403, 404, 405, 429, 500]
            ),
          ],
        ],
        '/api/openapi' => [
          'post' => [
            'operationId' => 'openapi',
            'summary' => 'Returns this description, for the API key used.',
            'responses' => $this->getResponses(['type' => 'object'], [401, 403, 405, 429, 500]),
          ],
        ],
      ],
      'components' => [
        'securitySchemes' => $securitySchemes,
        'schemas' => $schemas,
        'headers' => [
          'X-Request-Id' => ['description' => 'ID of the call in the usage log.', 'schema' => ['type' => 'string']],
          'X-RateLimit-Limit' => ['description' => 'Maximum number of calls in the period of the rate limit of the key. Sent only if the key has a rate limit.', 'schema' => ['type' => 'integer']],
          'X-RateLimit-Remaining' => ['description' => 'Number of calls left in the current period.', 'schema' => ['type' => 'integer']],
          'X-RateLimit-Reset' => ['description' => 'Seconds until the oldest call of the current period leaves it.', 'schema' => ['type' => 'integer']],
          'Retry-After' => ['description' => 'Seconds until a call is possible again.', 'schema' => ['type' => 'integer']],
        ],
      ],
    ];
  }

  /**
   * Returns the first paragraph of the PHPDoc comment of the controller class, joined to one line, or an empty string.
   *
   * @param string $className Full class name of the controller.
   *
   * @return string
   */
  public function getControllerSummary(string $className): string
  {
    $docComment = (string) (new \ReflectionClass($className))->getDocComment();

    $summary = [];
    foreach (preg_split('/\R/', $docComment) ?: [] as $line) {
      $line = trim(trim($line), '/* ');
      if ($line === '' || str_starts_with($line, '@')) {
        if (count($summary) > 0) break;
      } else {
        $summary[] = $line;
      }
    }

    return implode(' ', $summary);
  }

  /**
   * Returns the parameters declared by the controller (ApiController::$parameters) as JSON schemas, and the names of the required ones.
   * The declaration is read as the default value of the property, without creating the controller.
   *
   * @param string $className Full class name of the controller.
   *
   * @return array{properties: array<string, array|\stdClass>, required: string[]}
   */
  public function getControllerParameters(string $className): array
  {
    $declared = (new \ReflectionClass($className))->getDefaultProperties()['parameters'] ?? [];

    $properties = [];
    $required = [];
    foreach (is_array($declared) ? $declared : [] as $name => $schema) {
      $schema = is_array($schema) ? $schema : [];
      if (!empty($schema['required'])) {
        $required[] = (string) $name;
      }
      unset($schema['required']);

      // an empty schema (any value) must be encoded as a JSON object
      $properties[(string) $name] = count($schema) > 0 ? $schema : new \stdClass();
    }

    return ['properties' => $properties, 'required' => $required];
  }

  /**
   * Returns an example value of a parameter for the examples of `api/call`: its default, its first allowed value, or a value of its type.
   *
   * @param array $schema JSON schema of the parameter.
   *
   * @return mixed
   */
  private function getExampleValue(array $schema): mixed
  {
    if (array_key_exists('default', $schema)) return $schema['default'];
    if (isset($schema['enum']) && is_array($schema['enum']) && count($schema['enum']) > 0) return reset($schema['enum']);

    $type = is_array($schema['type'] ?? null) ? reset($schema['type']) : ($schema['type'] ?? '');

    return match ($type) {
      'integer', 'number' => 1,
      'boolean' => true,
      'array' => [],
      'object' => new \stdClass(),
      default => '',
    };
  }

  /**
   * Returns the `responses` of an operation: the successful response and the error responses.
   *
   * @param array $successSchema JSON schema of the successful response.
   * @param int[] $errorStatusCodes HTTP status codes of the error responses.
   *
   * @return array
   */
  private function getResponses(array $successSchema, array $errorStatusCodes): array
  {
    $headers = [
      'X-Request-Id' => ['$ref' => '#/components/headers/X-Request-Id'],
      'X-RateLimit-Limit' => ['$ref' => '#/components/headers/X-RateLimit-Limit'],
      'X-RateLimit-Remaining' => ['$ref' => '#/components/headers/X-RateLimit-Remaining'],
      'X-RateLimit-Reset' => ['$ref' => '#/components/headers/X-RateLimit-Reset'],
    ];

    $responses = [
      '200' => [
        'description' => 'Success.',
        'headers' => $headers,
        'content' => ['application/json' => ['schema' => $successSchema]],
      ],
    ];

    $descriptions = [
      400 => 'Invalid parameters, or a call from a session of a signed-in user.',
      401 => 'Invalid API key, IP address not allowed for the key, or invalid OAuth token.',
      403 => 'HTTPS is required, IP address not allowed, or not enough permissions.',
      404 => 'Unknown app or API controller.',
      405 => 'Method not allowed, use POST.',
      429 => 'Too many calls: rate limit of the key, or too many failed authentications from the IP address.',
      500 => 'Internal error.',
    ];

    foreach ($errorStatusCodes as $statusCode) {
      $responses[(string) $statusCode] = [
        'description' => $descriptions[$statusCode] ?? 'Error.',
        'headers' => $statusCode === 429 ? $headers + ['Retry-After' => ['$ref' => '#/components/headers/Retry-After']] : $headers,
        'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]],
      ];
    }

    return $responses;
  }

}
