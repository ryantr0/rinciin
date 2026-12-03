<?php

namespace App\Enums;

enum PlanStatus: string
{
    case Free = 'free';
    case Pro = 'pro';
    case Expired = 'expired';
}
