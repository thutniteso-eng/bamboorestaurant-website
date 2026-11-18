<?php

declare(strict_types=1);

return [
    'form' => [
        'bamboo_brand' => [
            'title' => 'Thương Hiệu Bamboo Phú Quốc',
            'fields' => [
                'bamboo_tagline_vi' => [
                    'label' => 'Khẩu hiệu (Tiếng Việt)',
                    'type' => 'text',
                    'span' => 'left',
                    'default' => 'Ẩm Thực Việt & Hải Sản Nướng Củi Tươi Sống Tại Bãi Biển Ông Lang',
                ],
                'bamboo_tagline_en' => [
                    'label' => 'Tagline (English)',
                    'type' => 'text',
                    'span' => 'right',
                    'default' => 'Authentic Vietnamese Fusion & Woodfire Grilled Seafood at Ong Lang Beach',
                ],
                'bamboo_open_hours' => [
                    'label' => 'Giờ mở cửa hiển thị',
                    'type' => 'text',
                    'span' => 'left',
                    'default' => '10:00 – 23:00 (Hàng ngày / Daily)',
                ],
                'bamboo_hotline' => [
                    'label' => 'Số điện thoại Hotline',
                    'type' => 'text',
                    'span' => 'right',
                    'default' => '+84 989 259 626',
                ],
                'bamboo_wifi_ssid' => [
                    'label' => 'Tên Wifi Nhà Hàng (Hiển thị trên Menu QR)',
                    'type' => 'text',
                    'span' => 'left',
                    'default' => 'Bamboo Restaurant Guest',
                ],
                'bamboo_wifi_pass' => [
                    'label' => 'Mật khẩu Wifi',
                    'type' => 'text',
                    'span' => 'right',
                    'default' => 'bamboophuquoc',
                ],
                'bamboo_primary_gold' => [
                    'label' => 'Màu Vàng Tre & Đèn Lồng (Primary Gold)',
                    'type' => 'colorpicker',
                    'span' => 'left',
                    'default' => '#D4A359',
                ],
                'bamboo_lantern_red' => [
                    'label' => 'Màu Đỏ Đèn Lồng (Lantern Red CTA)',
                    'type' => 'colorpicker',
                    'span' => 'right',
                    'default' => '#9E2A2B',
                ],
                'bamboo_bank_bin' => [
                    'label' => 'Ngân hàng nhận VietQR (Mã BIN / Tên tắt)',
                    'type' => 'text',
                    'span' => 'left',
                    'default' => 'VCB',
                ],
                'bamboo_bank_account' => [
                    'label' => 'Số Tài Khoản Ngân Hàng (VietQR)',
                    'type' => 'text',
                    'span' => 'right',
                    'default' => '0989259626',
                ],
                'bamboo_bank_holder' => [
                    'label' => 'Tên Chủ Tài Khoản (VietQR)',
                    'type' => 'text',
                    'span' => 'left',
                    'default' => 'BAMBOO RESTAURANT PHU QUOC',
                ],
                'bamboo_default_paper' => [
                    'label' => 'Khổ giấy in nhiệt mặc định (80mm / 58mm)',
                    'type' => 'text',
                    'span' => 'right',
                    'default' => '80mm',
                ],
            ],
        ],
    ],
];
