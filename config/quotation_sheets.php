<?php

/**
 * Tata letak tab quotation di Google Sheets per PT.
 *
 * Koordinat di bawah adalah kontrak antara aplikasi dan template resmi
 * masing-masing PT. Saat template dirapikan, cukup ubah nilai di sini tanpa
 * menyentuh service. Baris item memakai `insertDimension`
 * (`inheritFromBefore = true`) bila jumlah item melebihi baris bawaan
 * template, sehingga blok total dan TTD di bawahnya ikut bergeser rapi.
 */
return [

    'companies' => [

        'NTI' => [
            'template_tab' => 'TEMPLATE',
            'number_prefix' => 'No. Quotation : ',
            'cells' => [
                'number' => 'A1',
                'date' => 'F1',
                'type' => 'H1',
                'customer' => 'B2',
                'sales' => 'F2',
                'address' => 'B3',
                'contact' => 'B4',
                'project' => 'B5',
                'payment' => 'F6',
            ],
            'items' => [
                'start_row' => 9,
                'template_rows' => 10,
                'columns' => [
                    'no' => 'A',
                    'option' => 'B',
                    'scope' => 'C',
                    'description' => 'D',
                    'lead_time' => 'E',
                    'qty' => 'F',
                    'unit' => 'G',
                    'price' => 'H',
                    'disc' => 'I',
                    'total' => 'J',
                    'image' => 'K',
                ],
            ],
            'totals' => [
                'subtotal' => ['row' => 19, 'column' => 'J'],
                'discount' => ['row' => 20, 'column' => 'J'],
                'vat' => ['row' => 21, 'column' => 'J'],
                'shipping' => ['row' => 22, 'column' => 'J'],
                'grand_total' => ['row' => 23, 'column' => 'J'],
            ],
            'signature_row' => 27,
        ],

        'MGK' => [
            'template_tab' => 'TEMPLATE',
            'number_prefix' => 'No. ',
            'cells' => [
                'number' => 'A1',
                'date' => 'F1',
                'type' => 'H1',
                'customer' => 'B2',
                'sales' => 'F2',
                'address' => 'B3',
                'contact' => 'B4',
                'project' => 'B5',
                'payment' => 'F6',
            ],
            'items' => [
                'start_row' => 11,
                'template_rows' => 12,
                'columns' => [
                    'no' => 'A',
                    'option' => 'B',
                    'scope' => 'C',
                    'description' => 'D',
                    'lead_time' => 'E',
                    'qty' => 'F',
                    'unit' => 'G',
                    'price' => 'H',
                    'disc' => 'I',
                    'total' => 'J',
                    'image' => 'K',
                ],
            ],
            'totals' => [
                'subtotal' => ['row' => 23, 'column' => 'J'],
                'discount' => ['row' => 24, 'column' => 'J'],
                'vat' => ['row' => 25, 'column' => 'J'],
                'shipping' => ['row' => 26, 'column' => 'J'],
                'grand_total' => ['row' => 27, 'column' => 'J'],
            ],
            'signature_row' => 31,
        ],

        'TPS' => [
            'template_tab' => 'TEMPLATE',
            // Label "No. Quotation" sudah tercetak di sel sebelah kiri.
            'number_prefix' => '',
            'cells' => [
                'number' => 'A1',
                'date' => 'F1',
                'type' => 'H1',
                'customer' => 'B2',
                'sales' => 'F2',
                'address' => 'B3',
                'contact' => 'B4',
                'project' => 'B5',
                'payment' => 'F6',
            ],
            'items' => [
                'start_row' => 12,
                'template_rows' => 10,
                'columns' => [
                    'no' => 'A',
                    'option' => 'B',
                    'scope' => 'C',
                    'description' => 'D',
                    'lead_time' => 'E',
                    'qty' => 'F',
                    'unit' => 'G',
                    'price' => 'H',
                    'disc' => 'I',
                    'total' => 'J',
                    'image' => 'K',
                ],
            ],
            'totals' => [
                'subtotal' => ['row' => 22, 'column' => 'J'],
                'discount' => ['row' => 23, 'column' => 'J'],
                'vat' => ['row' => 24, 'column' => 'J'],
                'shipping' => ['row' => 25, 'column' => 'J'],
                'grand_total' => ['row' => 26, 'column' => 'J'],
            ],
            'signature_row' => 30,
        ],

        'WANI' => [
            'template_tab' => 'TEMPLATE',
            'number_prefix' => 'No. : ',
            'cells' => [
                'number' => 'A1',
                'date' => 'F1',
                'type' => 'H1',
                'customer' => 'B2',
                'sales' => 'F2',
                'address' => 'B3',
                'contact' => 'B4',
                'project' => 'B5',
                'payment' => 'F6',
            ],
            'items' => [
                'start_row' => 10,
                'template_rows' => 12,
                'columns' => [
                    'no' => 'A',
                    'option' => 'B',
                    'scope' => 'C',
                    'description' => 'D',
                    'lead_time' => 'E',
                    'qty' => 'F',
                    'unit' => 'G',
                    'price' => 'H',
                    'disc' => 'I',
                    'total' => 'J',
                    'image' => 'K',
                ],
            ],
            'totals' => [
                'subtotal' => ['row' => 22, 'column' => 'J'],
                'discount' => ['row' => 23, 'column' => 'J'],
                'vat' => ['row' => 24, 'column' => 'J'],
                'shipping' => ['row' => 25, 'column' => 'J'],
                'grand_total' => ['row' => 26, 'column' => 'J'],
            ],
            'signature_row' => 30,
        ],

    ],

    /*
     * Nama file spreadsheet resmi per PT. Dipakai halaman pengaturan untuk
     * mengecek apakah mapping Sales sudah menunjuk file yang benar.
     */
    'spreadsheet_title' => [
        'NTI' => 'Q-{code}-2026-NTI',
        'MGK' => 'Q-{code}-MGK-2026',
        'TPS' => 'Q-{code}-TPS2026',
        'WANI' => 'QUO-{code} 2026',
    ],

    // Kolom payload item: urutan baku hasil QuotationSheetPayload::build().
    'payload_columns' => [
        0 => 'no',
        1 => 'option',
        2 => 'scope',
        3 => 'description',
        4 => 'lead_time',
        5 => 'qty',
        6 => 'unit',
        7 => 'price',
        8 => 'disc',
        9 => 'total',
        10 => 'image',
    ],

];
