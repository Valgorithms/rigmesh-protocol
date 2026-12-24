<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum PeerTrustTier: string
{
    case OwnerDevice = 'owner_device';
    case TrustedFriend = 'trusted_friend';
    case TimeBoxedGuest = 'time_boxed_guest';
}
