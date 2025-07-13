<?php

return [

    'label' => 'Пагинация',

    'overview' => 'Бұл бетте :first - :last, жалпы - :total',

    'fields' => [

        'records_per_page' => [

            'label' => 'Параққа',

            'options' => [
                'all' => 'Барлығы',
            ],

        ],

    ],

    'actions' => [

        'first' => [
            'label' => 'Бірінші',
        ],

        'go_to_page' => [
            'label' => ':page бетке өту',
        ],

        'last' => [
            'label' => 'Соңғы',
        ],

        'next' => [
            'label' => 'Келесі',
        ],

        'previous' => [
            'label' => 'Алдыңғы',
        ],

    ],

];
