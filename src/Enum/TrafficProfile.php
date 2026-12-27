<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

/**
 * Adaptive traffic protection and transport-tuning profiles for different network conditions.
 */
enum TrafficProfile: string
{
    case Auto = 'auto';
    case DirectLan = 'direct_lan';
    case Bluetooth = 'bluetooth';
    case PublicWifi = 'public_wifi';
    case StrictFirewall = 'strict_firewall';
    case CellularMetered = 'cellular_metered';
}
