<?php

return [

    // Enable only after packaging counts and
    // actual consumption rules are verified.

    'enabled' => false,

    'service_types' => [
        'dine_in',
        'takeaway',
        'delivery',
        'outdoor',
    ],

    // Known packaging products.
    // No consumption quantities are invented.

    'materials' => [
        'sauce_cup' => 232,
        'kraft_round_high' => 233,
        'kraft_round_low' => 234,
        'kraft_rectangle' => 235,
        'paper_cup_small' => 236,
        'paper_cup_large' => 237,
        'garbage_bag' => 238,
        'straw' => 239,
        'gloves' => 240,
    ],

    // Structure:
    // product_id => [
    //     'takeaway' => [
    //         packaging_product_id => quantity
    //     ],
    // ],

    'product_rules' => [],

];
