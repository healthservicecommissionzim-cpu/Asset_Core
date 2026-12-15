<?php

return [
    // Items costing less than this (per unit) are expensed on purchase and not depreciated.
    'capitalisation_threshold' => (float) env('HSC_CAPITALISATION_THRESHOLD', 100),

    // The Commission's departments, as roles. Technical names stay stable; these are what people see.
    'role_labels' => [
        'super-admin' => 'IT – System Administrator',
        'administration' => 'Administration – Resource Owner / Manager',
        'procurement' => 'Procurement – Buyer',
        'transport-officer' => 'Transport Officer – Vehicles and Fuel',
        'accounts' => 'Accounts',
        'employee' => 'Staff (everyone)',
    ],
];
