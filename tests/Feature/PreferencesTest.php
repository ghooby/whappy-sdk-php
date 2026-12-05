<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\Fixtures;
use Tests\Support\TestCase;
use Whappy\Enums\DownloadMode;
use Whappy\Enums\ReadMode;
use Whappy\Models\Preferences;

final class PreferencesTest extends TestCase
{
    public function test_get(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['preferences' => Fixtures::preferences()]]);

        $preferences = $this->whappy()->preferences->get();

        $this->assertLastRequest('GET', '/preferences');
        self::assertTrue($preferences->history);
        self::assertFalse($preferences->historyFull);
        self::assertSame(DownloadMode::Async, $preferences->downloadMode);
        self::assertFalse($preferences->onlineEnabled);
        self::assertSame(ReadMode::OnDemand, $preferences->readMessages);
        self::assertSame(ReadMode::Off, $preferences->readStatus);
        self::assertTrue($preferences->callsReject);
        self::assertSame('Não atendemos ligações.', $preferences->callsMessage);
    }

    public function test_update_sends_only_defined_fields_without_envelope(): void
    {
        $this->transport->push(['code' => 'SUCCESS', 'data' => ['preferences' => Fixtures::preferences()]]);

        $result = $this->whappy()->preferences->update(new Preferences(readStatus: ReadMode::Off, callsReject: true));

        $this->assertLastRequest('PATCH', '/preferences', ['read' => ['status' => 'off'], 'calls' => ['reject' => true]]);
        self::assertSame(DownloadMode::Async, $result->downloadMode);
    }

    public function test_full_preferences_round_trip(): void
    {
        $preferences = Preferences::fromArray(Fixtures::preferences());

        self::assertSame(Fixtures::preferences(), $preferences->toArray());
        self::assertSame([], (new Preferences())->toArray());
        self::assertSame(['calls' => ['message' => '']], (new Preferences(callsMessage: ''))->toArray());
    }
}
