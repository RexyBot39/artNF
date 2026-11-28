<?php

namespace App\Enums;

enum ReviewStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Disputed = 'disputed';
    case Retracted = 'retracted';
}
