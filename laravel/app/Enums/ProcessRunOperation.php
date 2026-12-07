<?php

declare(strict_types=1);

namespace App\Enums;

enum ProcessRunOperation: string
{
    case ParsedProductsCreateRecords = 'parsed-products-create-records';
    case ParsedProductsSaveToStore = 'parsed-products-save-to-store';
}
