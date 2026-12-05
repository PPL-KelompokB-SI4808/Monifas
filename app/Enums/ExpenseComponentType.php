<?php

namespace App\Enums;

enum ExpenseComponentType: string
{
    case Material = 'material';
    case VendorService = 'vendor_service';
    case Operational = 'operational';
}
