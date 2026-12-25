<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Tests;

use PHPUnit\Framework\TestCase;
use Valgorithms\Rigmesh\Protocol\Dto\AudioChannelDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\AudioDeviceDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\AudioMixerStateDescriptor;
use Valgorithms\Rigmesh\Protocol\Enum\CapabilityScope;
use Valgorithms\Rigmesh\Protocol\Enum\DeviceKind;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;

final class AudioProtocolTest extends TestCase
{
    public function testAudioEnumsExposeExpectedValues(): void
    {
        self::assertSame('audio_observe', CapabilityScope::AudioObserve->value);
        self::assertSame('audio_read', CapabilityScope::AudioRead->value);
        self::assertSame('audio_write', CapabilityScope::AudioWrite->value);
        self::assertSame('audio_control', CapabilityScope::AudioControl->value);
        self::assertSame('audio', DeviceKind::Audio->value);
    }

    public function testAudioDeviceDescriptorRoundtripAndSanitization(): void
    {
        $device = new AudioDeviceDescriptor(
            deviceId: 'mic-1',
            name: 'Studio Mic host 192.0.2.10',
            direction: 'capture',
            kind: 'microphone',
            backend: 'wasapi',
            sampleRateHz: 48_000,
            channels: 1,
            bitDepth: 24,
            isDefault: true,
            isExclusiveCapable: true,
            peerId: 'peer-a',
            provenance: Provenance::Measured,
            osEnv: OsEnvironment::Windows,
            metadata: ['token' => 'secret-should-redact'],
        );

        $arr = $device->toArray();
        self::assertStringNotContainsString('192.0.2.10', $arr['name']);
        self::assertSame('[REDACTED]', $arr['metadata']['token']);

        $restored = AudioDeviceDescriptor::fromArray($arr);
        self::assertSame('mic-1', $restored->deviceId);
        self::assertSame('capture', $restored->direction);
        self::assertSame('microphone', $restored->kind);
        self::assertSame(48_000, $restored->sampleRateHz);
        self::assertSame(1, $restored->channels);
        self::assertSame(24, $restored->bitDepth);
        self::assertTrue($restored->isDefault);
        self::assertTrue($restored->isExclusiveCapable);
        self::assertSame(Provenance::Measured, $restored->provenance);
        self::assertSame(OsEnvironment::Windows, $restored->osEnv);
    }

    public function testAudioChannelAndMixerStateRoundtrip(): void
    {
        $channel = new AudioChannelDescriptor(
            channelId: 'IN1',
            label: 'Mic 1',
            role: 'hardware_input',
            sourceDeviceId: 'mic-1',
            gainDb: 3.5,
            pan: -0.25,
            muted: false,
            solo: true,
            mono: true,
            routes: [['bus_id' => 'B1', 'enabled' => true, 'send_gain_db' => 0.0, 'pre_fader' => false]],
            dsp: ['hpf_hz' => 80.0],
            peakDb: -6.2,
            rmsDb: -18.4,
            clipping: false,
            provenance: Provenance::Simulated,
        );
        $bus = new AudioChannelDescriptor(
            channelId: 'B1',
            label: 'Stream Mix',
            role: 'virtual_bus',
            provenance: Provenance::Simulated,
        );
        $device = new AudioDeviceDescriptor(
            deviceId: 'spk-1',
            name: 'Main Speakers',
            direction: 'render',
            kind: 'speaker',
            backend: 'virtual',
            provenance: Provenance::Simulated,
        );

        $state = new AudioMixerStateDescriptor(
            nodePeerId: 'peer-host',
            sampleRateHz: 48_000,
            blockSizeFrames: 480,
            masterMuted: false,
            activeScene: 'streaming',
            devices: [$device],
            inputs: [$channel],
            buses: [$bus],
            matrix: [['strip_id' => 'IN1', 'bus_id' => 'B1', 'enabled' => true]],
            recorderState: ['recording' => false],
            networkStreams: [['stream_id' => 1, 'direction' => 'tx']],
            provenance: Provenance::Simulated,
            osEnv: OsEnvironment::LinuxNative,
        );

        $arr = $state->toArray();
        self::assertSame(AudioMixerStateDescriptor::SCHEMA, $arr['schema']);

        $restored = AudioMixerStateDescriptor::fromArray($arr);
        self::assertSame('peer-host', $restored->nodePeerId);
        self::assertSame('streaming', $restored->activeScene);
        self::assertCount(1, $restored->devices);
        self::assertCount(1, $restored->inputs);
        self::assertCount(1, $restored->buses);
        self::assertSame('IN1', $restored->inputs[0]->channelId);
        self::assertSame(3.5, $restored->inputs[0]->gainDb);
        self::assertTrue($restored->inputs[0]->solo);
        self::assertSame('B1', $restored->buses[0]->channelId);
    }
}
