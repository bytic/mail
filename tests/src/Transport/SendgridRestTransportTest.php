<?php

declare(strict_types=1);

namespace Nip\Mail\Tests\Transport;

use Nip\Mail\Message;
use Nip\Mail\Tests\AbstractTest;
use Nip\Mail\Transport\SendgridRestTransport;
use SendGrid;
use SendGrid\Response;
use Symfony\Component\Mailer\Exception\TransportException;

class SendgridRestTransportTest extends AbstractTest
{
    public function testSend()
    {
        $message = $this->newMessage()
            ->replyTo('reply@example.com')
            ->cc('cc@example.com')
            ->bcc('bcc@example.com')
            ->html('<p>Hello {{name}}</p>')
            ->attach('content', 'file.txt', 'text/plain')
            ->attach('unnamed');
        $message->addMergeTag('name', 'Ana');
        $message->setCustomArgs(['category' => 'news', 'id' => 5]);

        $data = $this->send($message);

        $personalization = $data['personalizations'][0];
        self::assertSame('to@example.com', $personalization['to'][0]['email']);
        self::assertSame('cc@example.com', $personalization['cc'][0]['email']);
        self::assertSame('bcc@example.com', $personalization['bcc'][0]['email']);
        self::assertSame(['{{name}}' => 'Ana'], $personalization['substitutions']);
        self::assertSame('reply@example.com', $data['reply_to']['email']);
        self::assertSame(['text/plain', 'text/html'], array_column($data['content'], 'type'));
        self::assertSame('file.txt', $data['attachments'][0]['filename']);
        self::assertSame('content', base64_decode($data['attachments'][0]['content']));
        self::assertCount(2, $data['attachments']);
        self::assertSame(['news'], $data['categories']);
        self::assertSame(['id' => '5'], $personalization['custom_args']);
    }

    public function testSendTextOnly()
    {
        $data = $this->send($this->newMessage()->text('Hello'));

        self::assertSame([['type' => 'text/plain', 'value' => 'Hello']], $data['content']);
    }

    public function testErrorResponse()
    {
        $this->expectOutputString('');
        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Code [401]. HEADERS [X-Test: 1]. denied');

        $this->send($this->newMessage()->text('Hello'), new Response(401, 'denied', ['X-Test: 1']));
    }

    public function testMissingApiKey()
    {
        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('API key is NULL');

        (new SendgridRestTransport())->send($this->newMessage()->text('Hello'));
    }

    private function newMessage(): Message
    {
        return (new Message())->from('from@example.com')->to('to@example.com')->subject('Subject');
    }

    private function send(Message $message, ?Response $response = null): array
    {
        $api = \Mockery::mock(SendGrid::class);
        $api->shouldReceive('send')->once()
            ->with(\Mockery::capture($mail))
            ->andReturn($response ?? new Response(202));

        $transport = new class extends SendgridRestTransport {
            public $api;

            protected function createApi(): SendGrid
            {
                return $this->api;
            }
        };
        $transport->api = $api;
        $transport->send($message);

        return json_decode(json_encode($mail), true);
    }
}
