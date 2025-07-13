<?php

return [

    'pagination' => [
        'label' => 'Навигация по страницам',
        'overview' => 'Показано с :first по :last из :total результатов',
        'fields' => [
            'records_per_page' => [
                'label' => 'На странице',
            ],
        ],
    ],
    
    'column_toggle' => [

        'heading' => 'Бағандар',

    ],

    'columns' => [

        'actions' => [
            'label' => 'Әрекет|Әрекеттер',
        ],

        'text' => [

            'actions' => [
                'collapse_list' => 'Show :count less',
                'expand_list' => 'Show :count more',
            ],

            'more_list_items' => 'and :count more',

        ],

    ],

    'fields' => [

        'bulk_select_page' => [
            'label' => 'Select/deselect all items for bulk actions.',
        ],

        'bulk_select_record' => [
            'label' => 'Select/deselect item :key for bulk actions.',
        ],

        'bulk_select_group' => [
            'label' => 'Select/deselect group :title for bulk actions.',
        ],

        'search' => [
            'label' => 'Іздеу',
            'placeholder' => 'Іздеу',
            'indicator' => 'Іздеу',
        ],

    ],

    'summary' => [

        'heading' => 'Summary',

        'subheadings' => [
            'all' => 'All :label',
            'group' => ':group summary',
            'page' => 'This page',
        ],

        'summarizers' => [

            'average' => [
                'label' => 'Average',
            ],

            'count' => [
                'label' => 'Count',
            ],

            'sum' => [
                'label' => 'Sum',
            ],

        ],

    ],

    'actions' => [

        'disable_reordering' => [
            'label' => 'Finish reordering records',
        ],

        'enable_reordering' => [
            'label' => 'Reorder records',
        ],

        'filter' => [
            'label' => 'Сүзгі',
        ],

        'group' => [
            'label' => 'Group',
        ],

        'open_bulk_actions' => [
            'label' => 'Әрекеттер',
        ],

        'toggle_columns' => [
            'label' => 'Toggle columns',
        ],

    ],

    'empty' => [

        'heading' => 'Ақпарат толтырылмаған',

        'description' => '',

    ],

    'filters' => [

        'actions' => [

            'apply' => [
                'label' => 'Сүзгілерді қолдану',
            ],

            'remove' => [
                'label' => 'Сүзгіні алып тастаңыз',
            ],

            'remove_all' => [
                'label' => 'Барлық сүзгілерді алып тастау',
                'tooltip' => 'Барлық сүзгілерді алып тастау',
            ],

            'reset' => [
                'label' => 'Қалпына келтіру',
            ],

        ],

        'heading' => 'Сүзгілер',

        'indicator' => 'Белсенді сүзгілер',

        'multi_select' => [
            'placeholder' => 'Барлығы',
        ],

        'select' => [
            'placeholder' => 'Барлығы',
        ],

        'trashed' => [

            'label' => 'Deleted records',

            'only_trashed' => 'Only deleted records',

            'with_trashed' => 'With deleted records',

            'without_trashed' => 'Without deleted records',

        ],

    ],

    'grouping' => [

        'fields' => [

            'group' => [
                'label' => 'Group by',
                'placeholder' => 'Group by',
            ],

            'direction' => [

                'label' => 'Group direction',

                'options' => [
                    'asc' => 'Ascending',
                    'desc' => 'Descending',
                ],

            ],

        ],

    ],

    'reorder_indicator' => 'Drag and drop the records into order.',

    'selection_indicator' => [

        'selected_count' => '1 жазба таңдалды|:count жазба таңдалды',

        'actions' => [

            'select_all' => [
                'label' => 'Барлығын таңдау :count',
            ],

            'deselect_all' => [
                'label' => 'Барлығын таңдаудан бас тарту',
            ],

        ],

    ],

    'sorting' => [

        'fields' => [

            'column' => [
                'label' => 'Sort by',
            ],

            'direction' => [

                'label' => 'Sort direction',

                'options' => [
                    'asc' => 'Ascending',
                    'desc' => 'Descending',
                ],

            ],

        ],

    ],

];
