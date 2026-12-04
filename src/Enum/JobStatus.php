<?php

namespace App\Enum;

enum JobStatus: string
{
    case New = 'new';
    case Seen = 'seen';
    case Applied = 'applied';
    case Rejected = 'rejected';
}