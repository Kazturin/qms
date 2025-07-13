<?php

return [

    'title' => 'Құпия сөзді қалпына келтіру',

    'heading' => 'Құпия сөзді қалпына келтіру',

    'form' => [

        'email' => [
            'label' => 'Электрондық пошта',
        ],

        'password' => [
            'label' => 'Құпия сөз',
            'validation_attribute' => 'password',
        ],

        'password_confirmation' => [
            'label' => 'Құпия сөзді растау',
        ],

        'actions' => [

            'reset' => [
                'label' => 'Құпия сөзді қалпына келтіру',
            ],

        ],

    ],

    'notifications' => [

        'throttled' => [
            'title' => 'Слишком много попыток сброса',
            'body' => 'Пожалуйста, попробуйте еще раз через :seconds секунд.',
        ],

    ],

];
