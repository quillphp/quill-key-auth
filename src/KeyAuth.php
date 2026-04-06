<?php

declare(strict_types=1);

namespace Quill\KeyAuth;

use Quill\Contracts\ConfigurableMiddleware;
use Quill\Contracts\MiddlewareInterface;
use Quill\Http\Request;
use Quill\Http\HttpResponse;

class KeyAuth implements MiddlewareInterface
{
    use ConfigurableMiddleware;

    /** @var array<string, mixed> */
    protected array $config = [];



    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge(self::defaults(), $config);
    }

    /**
     * @return array<string, mixed>
     */
    protected static function defaults(): array
    {
        return [
            'header'      => 'X-API-Key',
            'query'       => 'api_key',
            'keys'        => [], // Array of valid keys
            'validator'   => null, // Optional closure for custom validation
            'error_code'  => 401,
            'error_message' => 'Unauthorized: Invalid or missing API Key',
        ];
    }

    public function handle(Request $request, callable $next): mixed
    {
        $key = $this->extractKey($request);

        if (!$this->isValid($key)) {
            return new HttpResponse(
                ['error' => $this->config['error_message']],
                $this->config['error_code']
            );
        }

        return $next($request);
    }

    private function extractKey(Request $request): ?string
    {
        // Check header
        $header = $this->config['header'];
        $val = $request->header($header);
        if ($val !== null) {
            return $val;
        }

        // Check query param
        $query = $this->config['query'];
        if ($query) {
            $val = $request->query($query);
            if ($val !== null) {
                return (string)$val;
            }
        }

        return null;
    }

    private function isValid(?string $key): bool
    {
        if ($key === null) {
            return false;
        }

        // Custom validator
        if (is_callable($this->config['validator'])) {
            return ($this->config['validator'])($key);
        }

        // Simple lookup
        return in_array($key, $this->config['keys'], true);
    }
}
