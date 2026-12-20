<?php

return [
    'name' => 'Dental Chart (SVG/JSON)',
    'description' => 'Interactive SVG/JSON FDI adult dental chart replacing legacy Smarty clickmap forms.',
    'version' => '1.0.0',
    'license' => 'GPL-3.0',
    'acl_category' => 'patients',
    'acl_section' => 'med',
    'require' => [
        'openemr' => '>=8.0.0',
    ],
    'tables' => [
        'form_oe_dental_chart',
    ],
    'install' => [
        'sql' => 'sql/install.sql',
    ],
    'uninstall' => [
        'sql' => 'sql/uninstall.sql',
    ],
];
