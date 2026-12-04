<?php

use App\Models\Assembly;
use App\Models\AssemblyPart;
use App\Models\BusinessPartner;
use App\Models\Company;
use App\Models\DeliveryReceipt;
use App\Models\DeliveryReceiptLine;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\InventoryItemHistory;
use App\Models\Role;
use App\Models\SrfRequisition;
use App\Models\StockTransaction;
use App\Models\StockTransactionLine;
use App\Models\TransactionNotification;
use App\Models\User;
use App\Models\WarehouseLocation;

return [
    'enabled' => env('AUDIT_ENABLED', false),
    'models' => [
        Assembly::class,
        AssemblyPart::class,
        BusinessPartner::class,
        Company::class,
        DeliveryReceipt::class,
        DeliveryReceiptLine::class,
        Department::class,
        InventoryItem::class,
        InventoryItemHistory::class,
        Role::class,
        SrfRequisition::class,
        StockTransaction::class,
        StockTransactionLine::class,
        TransactionNotification::class,
        User::class,
        WarehouseLocation::class,
    ],
];
