<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\TestCase;
use Whappy\Enums\AudienceMode;
use Whappy\Enums\StatusType;
use Whappy\Exceptions\ConflictException;

final class StatusTest extends TestCase
{
    /** @return array<string,mixed> */
    private static function posted(string $type): array
    {
        return ['code' => 'SUCCESS', 'data' => ['status' => ['wid' => '3EB0STATUS', 'type' => $type, 'posted_at' => '2026-08-12T23:35:50.000000Z']]];
    }

    public function test_text_with_background(): void
    {
        $this->transport->push(self::posted('text'), 201);

        $status = $this->whappy()->status->text('Promoção até sexta!', background: '#25D366');

        $this->assertLastRequest('POST', '/status/text', ['text' => 'Promoção até sexta!', 'background' => '#25D366']);
        self::assertSame('3EB0STATUS', $status->wid);
        self::assertSame(StatusType::Text, $status->type);
        self::assertSame('2026-08-12T23:35:50+00:00', $status->postedAt?->format(DATE_ATOM));
    }

    public function test_media_statuses(): void
    {
        $this->transport->push(self::posted('image'), 201)->push(self::posted('video'), 201)->push(self::posted('voice'), 201);
        $whappy = $this->whappy();

        $whappy->status->image('fil_1', caption: 'Novidade');
        $this->assertLastRequest('POST', '/status/image', ['image' => 'fil_1', 'caption' => 'Novidade']);

        $whappy->status->video('https://x.dev/v.mp4');
        $this->assertLastRequest('POST', '/status/video', ['video' => 'https://x.dev/v.mp4']);

        $status = $whappy->status->voice('fil_2');
        $this->assertLastRequest('POST', '/status/voice', ['voice' => 'fil_2']);
        self::assertSame(StatusType::Voice, $status->type);
    }

    public function test_delete_and_audience(): void
    {
        $this->transport->push(['code' => 'SUCCESS'])
            ->push(['code' => 'SUCCESS', 'data' => ['audience' => ['mode' => 'blacklist', 'list' => ['5511@s.whatsapp.net'], 'recipients' => ['5512@s.whatsapp.net']]]]);
        $whappy = $this->whappy();

        $whappy->status->delete('3EB0STATUS');
        $this->assertLastRequest('DELETE', '/status/3EB0STATUS');

        $audience = $whappy->status->audience();
        $this->assertLastRequest('GET', '/status/audience');
        self::assertSame(AudienceMode::Blacklist, $audience->mode);
        self::assertSame(['5511@s.whatsapp.net'], $audience->list);
        self::assertSame(['5512@s.whatsapp.net'], $audience->recipients);
    }

    public function test_media_not_ready(): void
    {
        $this->transport->push(['code' => 'STATUS_MEDIA_NOT_READY', 'message' => 'Media is still processing.'], 409);

        try {
            $this->whappy()->status->image('fil_1');
            self::fail('Esperava ConflictException');
        } catch (ConflictException $e) {
            self::assertSame('STATUS_MEDIA_NOT_READY', $e->errorCode);
        }
    }
}
