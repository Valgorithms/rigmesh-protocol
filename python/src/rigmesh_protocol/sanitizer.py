from __future__ import annotations

import ipaddress
import re
from typing import Any

REDACTED = "[REDACTED]"

_SENSITIVE_KEY_FRAGMENTS = (
    "token",
    "secret",
    "password",
    "passwd",
    "api_key",
    "apikey",
    "private_key",
    "webhook",
    "authorization",
    "ssid",
    "bssid",
    "wifi_name",
    "network_name",
    "mac_address",
    "mac",
    "bdaddr",
    "bt_addr",
    "bluetooth_addr",
    "ip_address",
    "ipv4",
    "ipv6",
    "hostname",
    "host_name",
    "computer_name",
    "username",
    "user_name",
)

_MAC_RE = re.compile(r"\b(?:[0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}\b")
_IPV4_RE = re.compile(r"\b(?:(?:25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)\.){3}(?:25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)\b")
_IPV6_CANDIDATE_RE = re.compile(
    r"(?<![0-9A-Za-z:])(?:::|[0-9A-Fa-f]{1,4}:)[0-9A-Fa-f:.]*(?:%[A-Za-z0-9_.-]+)?(?![0-9A-Za-z:])"
)
_WIN_USER_BS_RE = re.compile(r"(?i)([A-Z]:\\Users\\)[^\\/\s\"']+")
_WIN_USER_FS_RE = re.compile(r"(?i)([A-Z]:/Users/)[^/\s\"']+")
_POSIX_USER_RE = re.compile(r"(/(?:home|Users)/)[^/\s\"']+")
_ANDROID_USER_RE = re.compile(r"(/data/user/\d+/)[^/\s\"']+")
_ANDROID_STORAGE_RE = re.compile(r"(/storage/emulated/)\d+")


def _is_valid_ipv6(candidate: str) -> bool:
    without_zone = candidate.split("%", 1)[0]
    try:
        ipaddress.IPv6Address(without_zone)
        return True
    except ValueError:
        return False


def _replace_ipv6(match: re.Match[str]) -> str:
    candidate = match.group(0)
    if _is_valid_ipv6(candidate):
        return "[REDACTED_IP]"
    trimmed = candidate.rstrip(".")
    if trimmed != candidate and _is_valid_ipv6(trimmed):
        return "[REDACTED_IP]" + candidate[len(trimmed) :]
    return candidate


def is_sensitive_key(key: str) -> bool:
    normalized = key.strip().lower()
    if normalized in {"ip", "mac", "address", "host"}:
        return True
    return any(fragment in normalized for fragment in _SENSITIVE_KEY_FRAGMENTS)


def sanitize_string(text: str) -> str:
    text = _MAC_RE.sub("[REDACTED_MAC]", text)
    text = _IPV6_CANDIDATE_RE.sub(_replace_ipv6, text)
    text = _IPV4_RE.sub("[REDACTED_IP]", text)
    text = _WIN_USER_BS_RE.sub(r"\1[REDACTED_USER]", text)
    text = _WIN_USER_FS_RE.sub(r"\1[REDACTED_USER]", text)
    text = _POSIX_USER_RE.sub(r"\1[REDACTED_USER]", text)
    text = _ANDROID_USER_RE.sub(r"\1[REDACTED_USER]", text)
    text = _ANDROID_STORAGE_RE.sub(r"\1[REDACTED_USER]", text)
    return text


def sanitize_mapping(data: Any) -> Any:
    if isinstance(data, dict):
        out: dict[str, Any] = {}
        for k, v in data.items():
            if isinstance(k, str) and is_sensitive_key(k):
                out[k] = REDACTED
            else:
                out[k] = sanitize_mapping(v)
        return out
    if isinstance(data, list):
        return [sanitize_mapping(item) for item in data]
    if isinstance(data, str):
        return sanitize_string(data)
    return data
