<?php

namespace Drupal\wmrecaptcha;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;

class FriendlyCaptcha
{
    /** The maximum size the API accepts, in bytes. */
    protected const MAX_RESPONSE_LENGTH = 16384;

    public function __construct(
        protected ClientInterface $client,
        protected LoggerInterface $logger,
        protected string $siteKey,
        protected string $apiKey,
        protected string $endpoint,
    ) {
    }

    public function getSiteKey(): string
    {
        return $this->siteKey;
    }

    /** Either 'global' or 'eu'. The latter requires an Advanced or Enterprise plan. */
    public function getEndpoint(): string
    {
        return $this->endpoint ?: 'global';
    }

    /**
     * Check the response the widget added to the submitted form.
     *
     * As Friendly Captcha recommends, visitors are let through when the check
     * itself is broken (outage, wrong keys). This is limited to failures a
     * visitor can't cause, otherwise it would be a way around the captcha.
     */
    public function verify(string $response): bool
    {
        // Until it's solved, the widget submits a placeholder like ".SOLVING".
        if ($response === '' || $response[0] === '.' || strlen($response) > self::MAX_RESPONSE_LENGTH) {
            return false;
        }

        try {
            $result = $this->client->request(
                'POST',
                sprintf('https://%s.frcapi.com/api/v2/captcha/siteverify', $this->getEndpoint()),
                [
                    'headers' => ['X-API-Key' => $this->apiKey],
                    // Not 'json': encoding that fails on invalid UTF-8, which
                    // would look like an outage and let the visitor through.
                    'form_params' => [
                        'response' => $response,
                        'sitekey' => $this->siteKey,
                    ],
                    'http_errors' => false,
                    'connect_timeout' => 3,
                    'timeout' => 5,
                ]
            );
        } catch (GuzzleException $e) {
            $this->logger->error('Friendly Captcha is unreachable, submission accepted without verification: @message', [
                '@message' => $e->getMessage(),
            ]);

            return true;
        }

        $status = $result->getStatusCode();
        $body = json_decode((string) $result->getBody(), true);

        if ($status === 200) {
            return ($body['success'] ?? false) === true;
        }

        $errorCode = $body['error']['error_code'] ?? 'unknown';
        $isAccepted = $status >= 500 || $status === 401 || $errorCode === 'sitekey_invalid';

        $this->logger->error('Friendly Captcha could not verify a submission, which was @result: HTTP @status, @code', [
            '@result' => $isAccepted ? 'accepted' : 'rejected',
            '@status' => $status,
            '@code' => $errorCode,
        ]);

        return $isAccepted;
    }
}
