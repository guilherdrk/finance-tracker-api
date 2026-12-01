<?php 

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Debit = 'debit';
    case Pix = 'pix';
    case Cash = 'cash';
    case Credit = 'credit';
}

