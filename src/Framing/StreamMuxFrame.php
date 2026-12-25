<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Framing;

use InvalidArgumentException;
use RuntimeException;

/**
 * Binary wire framing format RMX1 for multiplexed streams:
 *   4 bytes: ASCII magic "RMX1"
 *   4 bytes: big-endian uint32 stream ID
 *   1 byte:  bitmask flags (SYN, DATA, WINDOW_UPDATE, FIN, RST)
 *   4 bytes: big-endian uint32 payload length (or window increment for WINDOW_UPDATE)
 *   N bytes: raw binary payload (omitted / 0 bytes for WINDOW_UPDATE)
 */
final readonly class StreamMuxFrame
{
    public const string MAGIC = 'RMX1';
    public const int HEADER_BYTES = 13;
    public const int MAX_PAYLOAD_BYTES = 1_048_576; // 1 MiB
    public const int MAX_UINT32 = 0xFFFF_FFFF;

    public const int FLAG_SYN = 0x01;
    public const int FLAG_DATA = 0x02;
    public const int FLAG_WINDOW_UPDATE = 0x04;
    public const int FLAG_FIN = 0x08;
    public const int FLAG_RST = 0x10;
    public const int KNOWN_FLAGS_MASK =
        self::FLAG_SYN
        | self::FLAG_DATA
        | self::FLAG_WINDOW_UPDATE
        | self::FLAG_FIN
        | self::FLAG_RST;

    public function __construct(
        public int $streamId,
        public int $flags,
        public string $payload = '',
        public ?int $windowIncrement = null,
    ) {
        if ($streamId < 0 || $streamId > self::MAX_UINT32) {
            throw new InvalidArgumentException("Stream ID out of bounds: {$streamId}.");
        }
        if ($flags <= 0 || ($flags & ~self::KNOWN_FLAGS_MASK) !== 0) {
            throw new InvalidArgumentException("Invalid stream mux frame flags: {$flags}.");
        }

        if (($flags & self::FLAG_WINDOW_UPDATE) !== 0) {
            if ($flags !== self::FLAG_WINDOW_UPDATE) {
                throw new InvalidArgumentException('FLAG_WINDOW_UPDATE cannot be combined with other flags.');
            }
            if ($payload !== '') {
                throw new InvalidArgumentException('WINDOW_UPDATE frames must not carry a payload.');
            }
            if ($windowIncrement === null || $windowIncrement <= 0 || $windowIncrement > self::MAX_UINT32) {
                throw new InvalidArgumentException('WINDOW_UPDATE increment must be between 1 and 4294967295.');
            }
            return;
        }

        if ($windowIncrement !== null) {
            throw new InvalidArgumentException('windowIncrement is only valid for WINDOW_UPDATE frames.');
        }

        $payloadLen = strlen($payload);
        if ($payloadLen > self::MAX_PAYLOAD_BYTES) {
            throw new InvalidArgumentException(
                'Stream mux payload exceeds max size (' . $payloadLen . ' > ' . self::MAX_PAYLOAD_BYTES . ').'
            );
        }
    }

    public function hasFlag(int $flag): bool
    {
        return ($this->flags & $flag) !== 0;
    }

    public function lengthOrWindow(): int
    {
        if ($this->hasFlag(self::FLAG_WINDOW_UPDATE)) {
            return $this->windowIncrement ?? 0;
        }

        return strlen($this->payload);
    }

    public function encode(int $maxPayloadBytes = self::MAX_PAYLOAD_BYTES): string
    {
        self::assertMaxPayloadBounds($maxPayloadBytes);

        if (!$this->hasFlag(self::FLAG_WINDOW_UPDATE) && strlen($this->payload) > $maxPayloadBytes) {
            throw new InvalidArgumentException(
                'Stream mux payload exceeds max size (' . strlen($this->payload) . " > {$maxPayloadBytes})."
            );
        }

        return self::MAGIC
            . pack('NCN', $this->streamId, $this->flags, $this->lengthOrWindow())
            . $this->payload;
    }

    /**
     * Extract all complete RMX1 frames from a streaming byte buffer, mutating $buffer to keep trailing partial bytes.
     *
     * @return list<self>
     */
    public static function drain(string &$buffer, int $maxPayloadBytes = self::MAX_PAYLOAD_BYTES): array
    {
        self::assertMaxPayloadBounds($maxPayloadBytes);

        $frames = [];
        $offset = 0;
        $total = strlen($buffer);

        while ($total - $offset >= self::HEADER_BYTES) {
            $magic = substr($buffer, $offset, 4);
            if ($magic !== self::MAGIC) {
                throw new RuntimeException('Invalid stream mux frame magic.');
            }

            /** @var array{streamId: int, flags: int, lengthOrWindow: int} $header */
            $header = unpack('NstreamId/Cflags/NlengthOrWindow', substr($buffer, $offset + 4, 9));
            $streamId = $header['streamId'];
            $flags = $header['flags'];
            $lengthOrWindow = $header['lengthOrWindow'];

            if ($flags <= 0 || ($flags & ~self::KNOWN_FLAGS_MASK) !== 0) {
                throw new RuntimeException("Invalid stream mux frame flags: {$flags}.");
            }

            if (($flags & self::FLAG_WINDOW_UPDATE) !== 0) {
                if ($flags !== self::FLAG_WINDOW_UPDATE) {
                    throw new RuntimeException('FLAG_WINDOW_UPDATE cannot be combined with other flags.');
                }
                if ($lengthOrWindow <= 0) {
                    throw new RuntimeException("Window update increment out of bounds: {$lengthOrWindow}.");
                }

                $frames[] = new self(
                    streamId: $streamId,
                    flags: $flags,
                    payload: '',
                    windowIncrement: $lengthOrWindow,
                );
                $offset += self::HEADER_BYTES;
                continue;
            }

            if ($lengthOrWindow > $maxPayloadBytes) {
                throw new RuntimeException("Stream mux payload length out of bounds: {$lengthOrWindow}.");
            }

            $frameSize = self::HEADER_BYTES + $lengthOrWindow;
            if ($total - $offset < $frameSize) {
                break;
            }

            $payload = substr($buffer, $offset + self::HEADER_BYTES, $lengthOrWindow);
            $frames[] = new self(
                streamId: $streamId,
                flags: $flags,
                payload: $payload,
            );
            $offset += $frameSize;
        }

        if ($offset > 0) {
            $buffer = substr($buffer, $offset);
        }

        return $frames;
    }

    public static function decodeSingle(string $bytes, int $maxPayloadBytes = self::MAX_PAYLOAD_BYTES): self
    {
        $buf = $bytes;
        $frames = self::drain($buf, $maxPayloadBytes);
        if (count($frames) !== 1 || $buf !== '') {
            throw new RuntimeException('Expected exactly one complete stream mux frame.');
        }

        return $frames[0];
    }

    private static function assertMaxPayloadBounds(int $maxPayloadBytes): void
    {
        if ($maxPayloadBytes < 0 || $maxPayloadBytes > self::MAX_PAYLOAD_BYTES) {
            throw new InvalidArgumentException("Invalid stream mux max payload limit: {$maxPayloadBytes}.");
        }
    }
}
