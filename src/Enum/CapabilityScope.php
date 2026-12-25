<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum CapabilityScope: string
{
    case Observe = 'observe';
    case Compute = 'compute';
    case Lifecycle = 'lifecycle';
    case EnvManage = 'env_manage';
    case Control = 'control';
    case StorageRead = 'storage_read';
    case StorageWrite = 'storage_write';
    case StorageDelete = 'storage_delete';
    case RamPoolRead = 'ram_pool_read';
    case RamPoolWrite = 'ram_pool_write';
    case StreamView = 'stream_view';
    case InputPointer = 'input_pointer';
    case InputKeyboard = 'input_keyboard';
    case InputGamepad = 'input_gamepad';
    case InputClipboard = 'input_clipboard';
    case AudioObserve = 'audio_observe';
    case AudioRead = 'audio_read';
    case AudioWrite = 'audio_write';
    case AudioControl = 'audio_control';
    case WanRelay = 'wan_relay';
    case NetObserve = 'net_observe';
    case NetTunnelLoopback = 'net_tunnel_loopback';
    case NetLanForward = 'net_lan_forward';
    case NetInternetProxy = 'net_internet_proxy';
    case NetVpnExit = 'net_vpn_exit';
}
