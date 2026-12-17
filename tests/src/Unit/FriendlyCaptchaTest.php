<?php

namespace Drupal\Tests\wmrecaptcha\Unit;

use Drupal\wmrecaptcha\FriendlyCaptcha;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class FriendlyCaptchaTest extends TestCase
{
    /** @var array */
    protected $requests = [];

    public function testRequest(): void
    {
        $this->verify(new Response(200, [], '{"success": true}'), 'token', 'eu');

        $request = $this->requests[0]['request'];
        parse_str((string) $request->getBody(), $body);

        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://eu.frcapi.com/api/v2/captcha/siteverify', (string) $request->getUri());
        self::assertSame('api-key', $request->getHeaderLine('X-API-Key'));
        self::assertSame(['response' => 'token', 'sitekey' => 'site-key'], $body);
    }

    public function testEndpointDefaultsToGlobal(): void
    {
        $this->verify(new Response(200, [], '{"success": true}'), 'token', '');

        self::assertSame('global.frcapi.com', $this->requests[0]['request']->getUri()->getHost());
    }

    #[DataProvider('provideResults')]
    public function testResult(Response|ConnectException $result, bool $isAccepted, bool $isLogged): void
    {
        self::assertSame($isAccepted, $this->verify($result, 'token', 'global', $isLogged));
    }

    public static function provideResults(): array
    {
        return [
            'solved' => [new Response(200, [], '{"success": true}'), true, false],
            'invalid' => [self::error(200, 'response_invalid'), false, false],
            'duplicate' => [self::error(200, 'response_duplicate'), false, false],
            'expired' => [self::error(200, 'response_timeout'), false, false],
            'unexpected body' => [new Response(200, [], 'nope'), false, false],

            // Failures a visitor can't cause: let them through.
            'unreachable' => [new ConnectException('Timeout', new Request('POST', '/')), true, true],
            'outage' => [new Response(503, [], '<html></html>'), true, true],
            'wrong API key' => [self::error(401, 'auth_invalid'), true, true],
            'wrong site key' => [self::error(400, 'sitekey_invalid'), true, true],

            // Failures a visitor might cause: don't offer a way around the captcha.
            'bad request' => [self::error(400, 'bad_request'), false, true],
            'blocked' => [new Response(403, [], '<html></html>'), false, true],
            'rate limited' => [new Response(429), false, true],
        ];
    }

    #[DataProvider('provideUnsolvedResponses')]
    public function testUnsolvedResponseIsRejectedWithoutRequest(string $response): void
    {
        self::assertFalse($this->verify(new Response(200, [], '{"success": true}'), $response));
        self::assertCount(0, $this->requests);
    }

    public static function provideUnsolvedResponses(): array
    {
        return [
            'empty' => [''],
            'solving' => ['.SOLVING'],
            'unreachable' => ['.ERROR.UNREACHABLE~eyJzZGtfdiI6IjEuMS41In0'],
            'too long' => [str_repeat('a', 16385)],
        ];
    }

    public function testInvalidUtf8IsSentInsteadOfTreatedAsOutage(): void
    {
        self::assertFalse($this->verify(self::error(200, 'response_invalid'), "\xff"));
        self::assertCount(1, $this->requests);
    }

    protected function verify(
        Response|ConnectException $result,
        string $response,
        string $endpoint = 'global',
        bool $isLogged = false
    ): bool {
        $handler = HandlerStack::create(new MockHandler([$result]));
        $handler->push(Middleware::history($this->requests));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($isLogged ? self::once() : self::never())->method('error');

        return (new FriendlyCaptcha(new Client(['handler' => $handler]), $logger, 'site-key', 'api-key', $endpoint))
            ->verify($response);
    }

    protected static function error(int $status, string $code): Response
    {
        return new Response($status, [], json_encode(['success' => false, 'error' => ['error_code' => $code]]));
    }
}
