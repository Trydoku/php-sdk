<?php

declare(strict_types=1);

namespace Trydoku\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Trydoku\Config;

final class ConfigTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $config = new Config(apiToken: 'test-token');

        $this->assertSame('test-token', $config->apiToken);
        $this->assertSame(Config::DEFAULT_BASE_URL, $config->baseUrl);
    }

    public function testCustomValues(): void
    {
        $config = new Config(
            apiToken: 'custom-token',
            baseUrl: 'https://custom.api/v1',
        );

        $this->assertSame('custom-token', $config->apiToken);
        $this->assertSame('https://custom.api/v1', $config->baseUrl);
    }

    public function testEmptyTokenThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('API token must not be empty');

        new Config(apiToken: '');
    }

    public function testWhitespaceOnlyTokenThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Config(apiToken: '   ');
    }

    /** @return iterable<string, array{string}> */
    public static function invalidBaseUrlProvider(): iterable
    {
        yield 'remote http' => ['http://api.test/v1'];
        yield 'query' => ['https://api.test/v1?tenant=test'];
        yield 'empty query' => ['https://api.test/v1?'];
        yield 'fragment' => ['https://api.test/v1#anchor'];
        yield 'empty' => [''];
        yield 'relative path' => ['/api/v1'];
        yield 'scheme-relative' => ['//api.test/v1'];
        yield 'missing host' => ['https:///v1'];
        yield 'port without host' => ['https://:443/v1'];
        yield 'userinfo' => ['https://user:secret@api.test/v1'];
        yield 'user only' => ['https://user@api.test/v1'];
        yield 'unsupported scheme' => ['ftp://api.test/v1'];
        yield 'file scheme' => ['file:///etc/passwd'];
        yield 'newline' => ["https://api.test/v1\nX-Injected: 1"];
        yield 'space' => ['https://api.test/v 1'];
        yield 'leading space' => [' https://api.test/v1'];
        yield 'null byte' => ["https://api.test\0/v1"];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidBaseUrlProvider')]
    public function testInvalidBaseUrlThrows(string $baseUrl): void
    {
        try {
            new Config(apiToken: 'secret-token', baseUrl: $baseUrl);
            $this->fail('Expected InvalidArgumentException.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringNotContainsString('secret-token', $exception->getMessage());
            $this->assertStringNotContainsString('secret', $exception->getMessage());
        }
    }

    /** @return iterable<string, array{string}> */
    public static function validBaseUrlProvider(): iterable
    {
        yield 'default' => [Config::DEFAULT_BASE_URL];
        yield 'custom host with port and prefix' => ['https://proxy.example.com:8443/proxy/api/v1/'];
        yield 'uppercase scheme' => ['HTTPS://api.test/v1'];
        yield 'ipv6 host' => ['https://[2001:db8::1]/v1'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('validBaseUrlProvider')]
    public function testValidHttpsBaseUrlIsAccepted(string $baseUrl): void
    {
        $this->assertSame($baseUrl, (new Config(apiToken: 'token', baseUrl: $baseUrl))->baseUrl);
    }

    /** @return iterable<string, array{string}> */
    public static function localHttpProvider(): iterable
    {
        yield 'localhost' => ['http://localhost:8000/api/v1'];
        yield 'ipv4 loopback' => ['http://127.0.0.1/api/v1'];
        yield 'ipv6 loopback' => ['http://[::1]:8080/api/v1'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('localHttpProvider')]
    public function testLocalHttpRequiresExplicitOptIn(string $baseUrl): void
    {
        $config = new Config(apiToken: 'token', baseUrl: $baseUrl, allowInsecureLocalHttp: true);
        $this->assertTrue($config->allowInsecureLocalHttp);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Base URL must use HTTPS');
        new Config(apiToken: 'token', baseUrl: $baseUrl);
    }

    /** @return iterable<string, array{string}> */
    public static function remoteHttpProvider(): iterable
    {
        yield 'remote host' => ['http://api.test/v1'];
        yield 'localhost suffix' => ['http://localhost.evil.test/v1'];
        yield 'localhost prefix' => ['http://evil-localhost/v1'];
        yield 'loopback lookalike' => ['http://127.0.0.1.evil.test/v1'];
        yield 'other loopback address' => ['http://127.0.0.2/v1'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('remoteHttpProvider')]
    public function testRemoteHttpIsRejectedEvenWithLocalOptIn(string $baseUrl): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Config(apiToken: 'token', baseUrl: $baseUrl, allowInsecureLocalHttp: true);
    }

    public function testLocalOptInStillRejectsQuery(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Config(apiToken: 'token', baseUrl: 'http://localhost/v1?x=1', allowInsecureLocalHttp: true);
    }
}
