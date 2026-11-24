<?php

declare(strict_types=1);

namespace App\Enums;

enum Sentiment: string
{
    case Positif = 'positif';
    case Netral = 'netral';
    case Negatif = 'negatif';
}
