<?php

/*
 * This file is part of the overtrue/easy-sms.
 *
 * (c) overtrue <i@overtrue.me>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Overtrue\EasySms\Gateways;

use GuzzleHttp\Exception\ClientException;
use Overtrue\EasySms\Contracts\MessageInterface;
use Overtrue\EasySms\Contracts\PhoneNumberInterface;
use Overtrue\EasySms\Exceptions\GatewayErrorException;
use Overtrue\EasySms\Support\Config;
use Overtrue\EasySms\Traits\HasHttpRequest;

/**
 * Class FarazsmsGateway.
 *
 * @see https://docs.farazsms.com
 */
class FarazsmsGateway extends Gateway
{
    use HasHttpRequest;

    public const ENDPOINT_URL = 'https://api.farazsms.com';

    public const ENDPOINT_SIMPLE = '/ws/v1/sms/simple';

    public const ENDPOINT_PATTERN = '/ws/v1/sms/pattern';

    public function getName()
    {
        return 'farazsms';
    }

    /**
     * @return array
     *
     * @throws GatewayErrorException
     */
    public function send(PhoneNumberInterface $to, MessageInterface $message, Config $config)
    {
        $apiKey = (string) $config->get('api_key', '');
        $lineNumber = (string) $config->get('line_number', $config->get('from', ''));
        $baseUrl = rtrim((string) $config->get('base_url', self::ENDPOINT_URL), '/');
        $numberFormat = (string) $config->get('number_format', 'english');
        $recipient = $to->getUniversalNumber();
        $template = $message->getTemplate($this);

        $headers = [
            'Api-Key' => $apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        if (! empty($template)) {
            $endpoint = $baseUrl.self::ENDPOINT_PATTERN;
            $params = [
                'code' => (string) $template,
                'attributes' => $message->getData($this),
                'recipient' => $recipient,
                'line_number' => $lineNumber,
            ];
        } else {
            $endpoint = $baseUrl.self::ENDPOINT_SIMPLE;
            $params = [
                'line_number' => $lineNumber,
                'text' => (string) $message->getContent($this),
                'recipients' => [$recipient],
                'number_format' => $numberFormat,
            ];
        }

        try {
            $result = $this->postJson($endpoint, $params, $headers);
        } catch (ClientException $e) {
            throw new GatewayErrorException($e->getMessage(), $e->getCode());
        }

        if (is_array($result) && isset($result['meta']['status']) && $result['meta']['status'] === false) {
            $errorMessage = (string) ($result['meta']['message'] ?? 'Faraz SMS request failed');
            $errorCode = (int) ($result['meta']['status_code'] ?? 0);
            throw new GatewayErrorException($errorMessage, $errorCode, $result);
        }

        return is_array($result) ? $result : ['response' => $result];
    }
}
