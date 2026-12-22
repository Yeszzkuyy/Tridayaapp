<?php

/**
 * Kontrak tata letak tab quotation di Google Sheets per PT.
 *
 * Setiap PT punya template resmi sendiri di tab `TEMPLATE`. Aplikasi hanya
 * menulis sel kiri (header + tabel item) dan membiarkan tabel perhitungan
 * proyek di sisi kanan (mulai kolom N/O) tetap utuh. Saat jumlah item atau
 * opsi lebih banyak, baris disisipkan dan disalin dengan `copyPaste` supaya
 * format serta rumus kiri-kanan ikut terbawa.
 *
 * `items.start_row` diperlakukan sebagai baris item pertama. Baris
 * `PROFESSIONAL SERVICES` berada tepat di bawah blok produk, dan baris item
 * instalasi tepat di bawahnya (start_row + 2 pada template kosong).
 */
return [

    'companies' => [

        'NTI' => [
            'template_tab' => 'TEMPLATE',
            'product_column_label' => "Product's Name",
            'item_code_prefix' => 'NTI-',
            'cells' => [
                'number' => 'B10',        // B10:D10
                'date' => 'E10',
                'delivery' => 'I10',
                'customer' => 'D3',
                'address' => 'D4',
                'contact' => 'D5',
                'email' => 'D6',
                'phone' => 'D7',
                'project' => 'D8',
                // Account Executive/E-mail/Phone kanan (L3:L5) sudah terisi
                // di template resmi tiap Sales; jangan ditimpa data user.
                // Label "Currency" di J7 dan nilainya di L7 juga milik template.
                'payment' => 'L6',
            ],
            'bold_cells' => ['D3', 'D8'],
            'items' => [
                'start_row' => 13,
                'columns' => [
                    'no' => 'B',
                    'item_code' => 'C',
                    'description' => 'E',
                    'service_duration' => 'F',
                    'lead_time' => 'G',
                    'qty' => 'H',
                    'unit' => 'I',
                    'price' => 'J',
                    'disc' => 'K',
                    'total' => 'L',
                ],
            ],
            'service_duration_column' => 'F',
            'disc_column' => 'K',
            'shipping' => ['row' => 22, 'column' => 'N'],
            'project_calc' => [
                'columns' => [
                    'supplier' => 'O',
                    'item_code' => 'P',
                    'qty' => 'Q',
                    'msrp' => 'R',
                    'msrp_subtotal' => 'S',
                    'margin_percent' => 'T',
                    'buying_price' => 'U',
                    'buying_subtotal' => 'V',
                    'profit_percent' => 'W',
                    'profit_value' => 'X',
                ],
                'profit_basis' => 'left_total',
            ],
            // Dipakai saat quotation punya lebih dari satu opsi.
            'option_block' => ['header_row' => 12, 'grand_total_row' => 22],
        ],

        'MGK' => [
            'template_tab' => 'TEMPLATE',
            'product_column_label' => 'Product Details',
            'item_code_prefix' => 'MGK-',
            'cells' => [
                'number' => 'I1',
                'customer' => 'D3',
                'address' => 'D4',
                'contact' => 'D5',
                'email' => 'D6',
                'phone' => 'D7',
                'project' => 'D10',
                'date' => 'K3',
                'delivery' => 'K4',
                'payment' => 'K5',
                'currency' => 'K7',
            ],
            'bold_cells' => ['D3', 'D10'],
            'items' => [
                'start_row' => 13,
                'columns' => [
                    'no' => 'B',
                    'item_code' => 'C', // C:D merged untuk Product Details
                    'description' => 'E',
                    'lead_time' => 'F',
                    'qty' => 'G',
                    'unit' => 'H',
                    'price' => 'I',
                    'disc' => 'J',
                    'total' => 'K',
                ],
            ],
            'disc_column' => 'J',
            'shipping' => ['row' => 26, 'column' => 'O'],
            'project_calc' => [
                'columns' => [
                    'supplier' => 'O',
                    'item_code' => 'P',
                    'qty' => 'Q',
                    'msrp' => 'R',
                    'msrp_subtotal' => 'S',
                    'margin_percent' => 'T',
                    'buying_price' => 'U',
                    'buying_subtotal' => 'V',
                    'profit_percent' => 'W',
                    'profit_value' => 'X',
                ],
                'profit_basis' => 'msrp_subtotal',
            ],
            'option_block' => ['header_row' => 12, 'grand_total_row' => 26],
        ],

        'TPS' => [
            'template_tab' => 'TEMPLATE',
            'product_column_label' => 'Item Name',
            'item_code_prefix' => 'TPS-',
            'cells' => [
                'customer' => 'D3',
                'address' => 'D4',
                'contact' => 'D5',
                'phone' => 'D6',
                'email' => 'D7',
                'project' => 'D8',
                'date' => 'K3',
                'number' => 'K4',
                'delivery' => 'K5',
                'payment' => 'K6',
            ],
            'bold_cells' => ['D3', 'D8'],
            'items' => [
                'start_row' => 11,
                'columns' => [
                    'no' => 'B',
                    'item_code' => 'C',
                    'description' => 'E',
                    'lead_time' => 'F',
                    'qty' => 'G',
                    'unit' => 'H',
                    'price' => 'I',
                    'disc' => 'J',
                    'total' => 'K',
                ],
            ],
            'disc_column' => 'J',
            'shipping' => ['row' => 25, 'column' => 'O'],
            'project_calc' => [
                'columns' => [
                    'supplier' => 'N',
                    'item_code' => 'O',
                    'qty' => 'P',
                    'msrp' => 'Q',
                    'msrp_subtotal' => 'R',
                    'margin_percent' => 'S',
                    'buying_price' => 'T',
                    'buying_subtotal' => 'U',
                    'profit_percent' => 'V',
                    'profit_value' => 'W',
                ],
                'profit_basis' => 'left_total',
            ],
            'option_block' => ['header_row' => 10, 'grand_total_row' => 25],
        ],

        'WANI' => [
            'template_tab' => 'TEMPLATE',
            'product_column_label' => 'Scope of Supply',
            'item_code_prefix' => 'WAN-',
            'cells' => [
                'number' => 'B5',          // B5:D5
                'customer' => 'D8',
                'address' => 'D9',
                'contact' => 'D10',
                'email' => 'D11',
                'phone' => 'D12',
                'project' => 'I9',         // I9:K10
                'payment' => 'J11',
                'date' => 'I12',
            ],
            'bold_cells' => ['D8', 'I9'],
            'items' => [
                'start_row' => 15,
                'columns' => [
                    'no' => 'B',
                    'item_code' => 'C',
                    'description' => 'E',
                    'lead_time' => 'F',
                    'qty' => 'G',
                    'unit' => 'H',
                    'price' => 'I',
                    'disc' => 'J',
                    'total' => 'K',
                ],
            ],
            'disc_column' => 'J',
            'shipping' => ['row' => 25, 'column' => 'O'],
            'project_calc' => [
                'columns' => [
                    'supplier' => 'N',
                    'item_code' => 'O',
                    'qty' => 'P',
                    'msrp' => 'Q',
                    'msrp_subtotal' => 'R',
                    'margin_percent' => 'S',
                    'buying_price' => 'T',
                    'buying_subtotal' => 'U',
                    'profit_percent' => 'V',
                    'profit_value' => 'W',
                ],
                'profit_basis' => 'left_total',
            ],
            'option_block' => ['header_row' => 14, 'grand_total_row' => 25],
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

    // Kolom payload item: urutan baku hasil QuotationSheetPayload::itemRow().
    'payload_columns' => [
        0 => 'no',
        1 => 'item_code',
        2 => 'description',
        3 => 'service_duration',
        4 => 'lead_time',
        5 => 'qty',
        6 => 'unit',
        7 => 'price',
        8 => 'disc',
        9 => 'total',
        10 => 'image',
    ],

];
