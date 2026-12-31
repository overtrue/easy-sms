<?php

/*
 * This file is part of the overtrue/easy-sms.
 *
 * (c) overtrue <i@overtrue.me>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Overtrue\EasySms\Tests\Gateways;

use Overtrue\EasySms\Exceptions\GatewayErrorException;
use Overtrue\EasySms\Gateways\FarazsmsGateway;
use Overtrue\EasySms\Message;
use Overtrue\EasySms\PhoneNumber;
use Overtrue\EasySms\Support\Config;
use Overtrue\EasySms\Tests\TestCase;

class FarazsmsGatewayTest extends TestCase
{
    public function test_send_simple_sms()
    {
        $config = [
            'api_key' => 'test-api-key',
            'line_number' => '+983000505',
        ];

        $gateway = \Mockery::mock(FarazsmsGateway::class.'[postJson]', [$config])->shouldAllowMockingProtectedMethods();

        $expectedResponse = [
            'meta' => [
                'status' => true,
                'message' => 'OK',
            ],
            'data' => [
                'message_outbox_ids' => [123456],
            ],
        ];

        $gateway->shouldReceive('postJson')
            ->with(
                'https://api.farazsms.com/ws/v1/sms/simple',
                [
                    'line_number' => '+983000505',
                    'text' => 'Hello from Easy SMS',
                    'recipients' => ['+989121234567'],
                    'number_format' => 'english',
                ],
                [
                    'Api-Key' => 'test-api-key',
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ]
            )
            ->andReturn($expectedResponse)
            ->once();

        $message = new Message(['content' => 'Hello from Easy SMS']);
        $configObj = new Config($config);

        $this->assertSame($expectedResponse, $gateway->send(new PhoneNumber(9121234567, 98), $message, $configObj));
    }

    public function test_send_pattern_sms()
    {
        $config = [
            'api_key' => 'test-api-key',
            'line_number' => '+983000505',
        ];

        $gateway = \Mockery::mock(FarazsmsGateway::class.'[postJson]', [$config])->shouldAllowMockingProtectedMethods();

        $expectedResponse = [
            'meta' => [
                'status' => true,
                'message' => 'OK',
            ],
            'data' => [
                'message_outbox_ids' => [654321],
            ],
        ];

        $gateway->shouldReceive('postJson')
            ->with(
                'https://api.farazsms.com/ws/v1/sms/pattern',
                [
                    'code' => 'otp-pattern-01',
                    'attributes' => ['code' => '482910'],
                    'recipient' => '+989121234567',
                    'line_number' => '+983000505',
                ],
                [
                    'Api-Key' => 'test-api-key',
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ]
            )
            ->andReturn($expectedResponse)
            ->once();

        $message = new Message([
            'template' => 'otp-pattern-01',
            'data' => ['code' => '482910'],
        ]);
        $configObj = new Config($config);

        $this->assertSame($expectedResponse, $gateway->send(new PhoneNumber(9121234567, 98), $message, $configObj));
    }

    public function test_send_throws_on_api_error()
    {
        $config = [
            'api_key' => 'invalid-key',
            'line_number' => '+983000505',
        ];

        $gateway = \Mockery::mock(FarazsmsGateway::class.'[postJson]', [$config])->shouldAllowMockingProtectedMethods();

        $gateway->shouldReceive('postJson')
            ->andReturn([
                'meta' => [
                    'status' => false,
                    'status_code' => 401,
                    'message' => 'Unauthorized',
                ],
            ])
            ->once();

        $message = new Message(['content' => 'Test message']);
        $configObj = new Config($config);

        $this->expectException(GatewayErrorException::class);
        $this->expectExceptionMessage('Unauthorized');
        $this->expectExceptionCode(401);

        $gateway->send(new PhoneNumber(9121234567, 98), $message, $configObj);
    }
}
