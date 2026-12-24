<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Framing;

use InvalidArgumentException;
use JsonException;
use RuntimeException;

/**
 * Binary wire framing format RM01:
 *   4 bytes: ASCII magic "RM01"
 *   4 bytes: big-endian uint32 header JSON length
 *   4 bytes: big-endian uint32 raw payload length
 *   N bytes: UTF-8 JSON header
 *   M bytes: raw binary payload
 */
final class FrameCodec
{
    public const string MAGIC = 'RM01';
    public const int PREFIX_BYTES = 12;
    public const int DEFAULT_MAX_HEADER_BYTES = 262_144; // 256 KiB
    public const int DEFAULT_MAX_PAYLOAD_BYTES = 16_777_216; // 16 MiB

    public function __construct(
        private readonly int $maxHeaderBytes = self::DEFAULT_MAX_HEADER_BYTES,
        private readonly int $maxPayloadBytes = self::DEFAULT_MAX_PAYLOAD_BYTES,
    ) {
        if ($maxHeaderBytes <= 0 || $maxPayloadBytes < 0) {
            throw new InvalidArgumentException('Invalid frame size limits.');
        }
    }

    public function encode(Frame $frame): string
    {
        try {
            $headerJson = json_encode($frame->header, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('Frame header is not JSON-encodable.', 0, $e);
        }

        $headerLen = strlen($headerJson);
        $payloadLen = strlen($frame->payload);

        if ($headerLen > $this->maxHeaderBytes) {
            throw new InvalidArgumentException("Header exceeds max size ({$headerLen} > {$this->maxHeaderBytes}).");
        }
        if ($payloadLen > $this->maxPayloadBytes) {
            throw new InvalidArgumentException("Payload exceeds max size ({$payloadLen} > {$this->maxPayloadBytes}).");
        }

        return self::MAGIC . pack('NN', $headerLen, $payloadLen) . $headerJson . $frame->payload;
    }

    /**
     * Extract all complete frames from a streaming byte buffer, mutating $buffer to keep any trailing partial bytes.
     *
     * @return list<Frame>
     */
    public function drain(string &$buffer): array
    {
        $frames = [];
        $offset = 0;
        $total = strlen($buffer);

        while ($total - $offset >= self::PREFIX_BYTES) {
            $magic = substr($buffer, $offset, 4);
            if ($magic !== self::MAGIC) {
                throw new RuntimeException('Invalid frame magic.');
            }

            /** @var array{1: int, 2: int} $lengths */
            $lengths = unpack('N2', substr($buffer, $offset + 4, 8));
            $headerLen = $lengths[1];
            $payloadLen = $lengths[2];

            if ($headerLen <= 0 || $headerLen > $this->maxHeaderBytes) {
                throw new RuntimeException("Frame header length out of bounds: {$headerLen}.");
            }
            if ($payloadLen > $this->maxPayloadBytes) {
                throw new RuntimeException("Frame payload length out of bounds: {$payloadLen}.");
            }

            $frameSize = self::PREFIX_BYTES + $headerLen + $payloadLen;
            if ($total - $offset < $frameSize) {
                break;
            }

            $headerRaw = substr($buffer, $offset + self::PREFIX_BYTES, $headerLen);
            $payload = substr($buffer, $offset + self::PREFIX_BYTES + $headerLen, $payloadLen);

            try {
                $decoded = json_decode($headerRaw, true, 64, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                throw new RuntimeException('Malformed JSON frame header.', 0, $e);
            }

            if (!is_array($decoded)) {
                throw new RuntimeException('Frame header must decode to an object/array.');
            }

            $frames[] = new Frame($decoded, $payload);
            $offset += $frameSize;
        }

        if ($offset > 0) {
            $buffer = substr($buffer, $offset);
        }

        return $frames;
    }

    public function decodeSingle(string $bytes): Frame
    {
        $buf = $bytes;
        $frames = $this->drain($buf);
        if (count($frames) !== 1 || $buf !== '') {
            throw new RuntimeException('Expected exactly one complete frame.');
        }

        return $frames[0];
    }
}
