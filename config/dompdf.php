<?php

return [
    'show_warnings' => false,
    'public_path' => null,
    'convert_entities' => true,

    'options' => [
        // Gunakan direktori sementara sistem agar aman di localhost maupun lingkungan serverless (read-only filesystem)
        'font_dir' => sys_get_temp_dir(),
        'font_cache' => sys_get_temp_dir(),
        'temp_dir' => sys_get_temp_dir(),
        'chroot' => realpath(base_path()),

        'allowed_protocols' => [
            'data://' => ['rules' => []],
            'file://' => ['rules' => []],
            'http://' => ['rules' => []],
            'https://' => ['rules' => []],
        ],

        'artifactPathValidation' => null,
        'log_output_file' => null,
        'enable_font_subsetting' => false,
        'pdf_backend' => 'CPDF',
        'default_media_type' => 'print',
        'default_paper_size' => 'a4',
        'default_paper_orientation' => 'landscape',
        'default_font' => 'DejaVu Sans',
        'dpi' => 96,

        // Aktifkan PHP inline untuk penomoran halaman otomatis (Halaman X dari Y) pada template internal
        'enable_php' => true,
        'enable_javascript' => false,
        'enable_remote' => false,
        'allowed_remote_hosts' => null,
        'font_height_ratio' => 1.1,
        'enable_html5_parser' => true,
    ],
];
