<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum OsEnvironment: string
{
    case Windows = 'windows';
    case LinuxNative = 'linux-native';
    case Wsl2 = 'wsl2';
    case MacOs = 'macos';
    case Android = 'android';
    case Unknown = 'unknown';
}
