from __future__ import annotations

import json
import struct
from dataclasses import dataclass
from typing import Any

MAGIC = b"RM01"
PREFIX_BYTES = 12
DEFAULT_MAX_HEADER_BYTES = 262_144
DEFAULT_MAX_PAYLOAD_BYTES = 16_777_216


@dataclass(frozen=True, slots=True)
class Frame:
    header: dict[str, Any]
    payload: bytes = b""


class FrameCodec:
    """Binary wire framing RM01 compatible byte-for-byte with PHP FrameCodec."""

    def __init__(
        self,
        max_header_bytes: int = DEFAULT_MAX_HEADER_BYTES,
        max_payload_bytes: int = DEFAULT_MAX_PAYLOAD_BYTES,
    ) -> None:
        if max_header_bytes <= 0 or max_payload_bytes < 0:
            raise ValueError("Invalid frame size limits.")
        self._max_header_bytes = max_header_bytes
        self._max_payload_bytes = max_payload_bytes

    def encode(self, frame: Frame) -> bytes:
        header_raw = json.dumps(frame.header, separators=(",", ":"), ensure_ascii=False).encode("utf-8")
        if len(header_raw) > self._max_header_bytes:
            raise ValueError(f"Header exceeds max size ({len(header_raw)} > {self._max_header_bytes}).")
        if len(frame.payload) > self._max_payload_bytes:
            raise ValueError(f"Payload exceeds max size ({len(frame.payload)} > {self._max_payload_bytes}).")
        return MAGIC + struct.pack(">II", len(header_raw), len(frame.payload)) + header_raw + frame.payload

    def drain(self, buffer: bytearray) -> list[Frame]:
        frames: list[Frame] = []
        offset = 0
        total = len(buffer)

        while total - offset >= PREFIX_BYTES:
            if bytes(buffer[offset : offset + 4]) != MAGIC:
                raise ValueError("Invalid frame magic.")
            header_len, payload_len = struct.unpack_from(">II", buffer, offset + 4)
            if header_len <= 0 or header_len > self._max_header_bytes:
                raise ValueError(f"Frame header length out of bounds: {header_len}.")
            if payload_len > self._max_payload_bytes:
                raise ValueError(f"Frame payload length out of bounds: {payload_len}.")

            frame_size = PREFIX_BYTES + header_len + payload_len
            if total - offset < frame_size:
                break

            h_start = offset + PREFIX_BYTES
            p_start = h_start + header_len
            header = json.loads(bytes(buffer[h_start:p_start]).decode("utf-8"))
            if not isinstance(header, dict):
                raise ValueError("Frame header must decode to a JSON object.")
            payload = bytes(buffer[p_start : p_start + payload_len])
            frames.append(Frame(header=header, payload=payload))
            offset += frame_size

        if offset:
            del buffer[:offset]
        return frames

    def decode_single(self, data: bytes) -> Frame:
        buf = bytearray(data)
        frames = self.drain(buf)
        if len(frames) != 1 or buf:
            raise ValueError("Expected exactly one complete frame.")
        return frames[0]
