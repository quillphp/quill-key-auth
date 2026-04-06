<?php

namespace Quill\KeyAuth\Tests\Feature;

use Quill\KeyAuth\Tests\TestCase;
use Quill\KeyAuth\KeyAuth;
use Quill\Http\HttpResponse;

class KeyAuthTest extends TestCase
{
    /**
     * Verify that a valid key provided in the header allows the request to pass.
     */
    public function test_valid_key_header_passes(): void
    {
        $middleware = KeyAuth::new([
            'keys'   => ['secret123', 'admin-key'],
            'header' => 'X-API-Key'
        ]);
        
        $request = $this->createRequest('GET', '/users', [
            'X-API-Key' => 'secret123'
        ]);
        
        $response = $middleware->handle($request, $this->getNextHandler(200, ['data' => 'ok']));
        
        $this->assertEquals(200, $response->status);
        $this->assertEquals('ok', $response->data['data']);
    }

    /**
     * Verify that an invalid key provided in the header returns a 401 Unauthorized response.
     */
    public function test_invalid_key_header_returns_401(): void
    {
        $middleware = KeyAuth::new([
            'keys'   => ['valid-key'],
            'header' => 'X-API-Key'
        ]);
        
        $request = $this->createRequest('GET', '/users', [
            'X-API-Key' => 'invalid-key'
        ]);
        
        $response = $middleware->handle($request, $this->getNextHandler(200));
        
        $this->assertEquals(401, $response->status);
        $this->assertStringContainsString('Unauthorized', json_encode($response->data));
    }

    /**
     * Verify that missing credentials return a 401 Unauthorized response.
     */
    public function test_missing_key_returns_401(): void
    {
        $middleware = KeyAuth::new(['keys' => ['some-key']]);
        $request = $this->createRequest('GET', '/users');
        
        $response = $middleware->handle($request, $this->getNextHandler(200));
        
        $this->assertEquals(401, $response->status);
    }

    /**
     * Verify that a valid key provided in the query string allows the request to pass.
     */
    public function test_valid_key_query_passes(): void
    {
        $middleware = KeyAuth::new([
            'keys'  => ['query-secret-789'],
            'query' => 'api_key'
        ]);
        
        // Mock query parameter
        $_GET['api_key'] = 'query-secret-789';
        
        $request = $this->createRequest('GET', '/users');
        
        $response = $middleware->handle($request, $this->getNextHandler(200));
        
        $this->assertEquals(200, $response->status);
    }
}
