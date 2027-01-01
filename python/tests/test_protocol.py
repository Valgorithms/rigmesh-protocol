import unittest

from rigmesh_protocol import Frame, FrameCodec, REDACTED, sanitize_mapping, sanitize_string


class ProtocolPythonTest(unittest.TestCase):
    def test_frame_round_trip_and_chunked_drain(self) -> None:
        codec = FrameCodec()
        f1 = Frame(header={"op": "ping", "seq": 1}, payload=b"\x00\x01\x02hello")
        f2 = Frame(header={"op": "pong", "seq": 2}, payload=b"")
        wire = codec.encode(f1) + codec.encode(f2)

        buf = bytearray()
        decoded = []
        for i in range(0, len(wire), 5):
            buf.extend(wire[i : i + 5])
            decoded.extend(codec.drain(buf))

        self.assertEqual(len(buf), 0)
        self.assertEqual(decoded, [f1, f2])

    def test_rejects_bad_magic_and_oversize(self) -> None:
        codec = FrameCodec(max_header_bytes=64, max_payload_bytes=16)
        with self.assertRaises(ValueError):
            codec.decode_single(b"BAD!" + b"\x00" * 12)
        with self.assertRaises(ValueError):
            codec.encode(Frame(header={"op": "big"}, payload=b"x" * 17))

    def test_privacy_sanitizer(self) -> None:
        raw = {
            "discord_token": "abc.def.ghi",
            "wifi_ssid": "MyHomeNet",
            "bssid": "aa:bb:cc:dd:ee:ff",
            "bdaddr": "11:22:33:44:55:66",
            "bt_addr": "22:33:44:55:66:77",
            "bluetooth_address": "33:44:55:66:77:88",
            "host": "my-pc",
            "note": "Connected from 192.168.1.42 (AA:BB:CC:DD:EE:FF) at C:\\Users\\alice\\work",
            "device": "Intel AI Boost",
        }
        cleaned = sanitize_mapping(raw)
        self.assertEqual(cleaned["discord_token"], REDACTED)
        self.assertEqual(cleaned["wifi_ssid"], REDACTED)
        self.assertEqual(cleaned["bssid"], REDACTED)
        self.assertEqual(cleaned["bdaddr"], REDACTED)
        self.assertEqual(cleaned["bt_addr"], REDACTED)
        self.assertEqual(cleaned["bluetooth_address"], REDACTED)
        self.assertEqual(cleaned["host"], REDACTED)
        self.assertNotIn("192.168.1.42", cleaned["note"])
        self.assertNotIn("AA:BB:CC:DD:EE:FF", cleaned["note"])
        self.assertNotIn("alice", cleaned["note"])
        self.assertEqual(cleaned["device"], "Intel AI Boost")
        self.assertEqual(sanitize_string("/home/bob/data"), "/home/[REDACTED_USER]/data")
        self.assertEqual(
            sanitize_string("/data/user/0/org.valgorithms.rigmesh/files"),
            "/data/user/0/[REDACTED_USER]/files",
        )
        self.assertEqual(
            sanitize_string("/storage/emulated/0/Download/rigmesh.apk"),
            "/storage/emulated/[REDACTED_USER]/Download/rigmesh.apk",
        )
        self.assertEqual(sanitize_string("peer fe80::1 ok"), "peer [REDACTED_IP] ok")
        self.assertEqual(sanitize_string("loopback ::1."), "loopback [REDACTED_IP].")
        self.assertEqual(sanitize_string("addr=2001:db8::dead:beef"), "addr=[REDACTED_IP]")
        self.assertEqual(sanitize_string("mapped=::ffff:192.0.2.1"), "mapped=[REDACTED_IP]")
        self.assertEqual(sanitize_string("zone=fe80::1%eth0"), "zone=[REDACTED_IP]")
        self.assertEqual(sanitize_string("Class::method std::vector"), "Class::method std::vector")


if __name__ == "__main__":
    unittest.main()
