<?php

namespace App\Enums;

enum SumberPresensi: string
{
    case MobileGps = 'Mobile-Gps';
    case IotFingerprint = 'Iot-Fingerprint';
    case Website = 'Website';
}