<?php

return [
    // Custom tables created via dbDelta() on activation.
    // @example
    // 'tables' => [
    //     [
    //         'name' => 'my_table',
    //         'columns' => "id BIGINT(20) unsigned NOT NULL AUTO_INCREMENT, name VARCHAR(191) NOT NULL, PRIMARY KEY (id)",
    //     ],
    // ],
    'tables' => [],

    // Columns added to existing tables on activation.
    // @example
    // 'updates' => [
    //     'my_table' => [
    //         ['name' => 'new_col', 'definition' => 'VARCHAR(191) NOT NULL DEFAULT ""'],
    //     ],
    // ],
    'updates' => [],
];
