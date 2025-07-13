<?php

return [

    'title' => 'Авторизоваться',

    'heading' => '',

    'actions' => [

        'register' => [
            'before' => 'или',
            'label' => 'зарегистрируйте учетную запись',
        ],

        'request_password_reset' => [
            'label' => 'Құпиясөзді ұмыттыңыз ба?',
        ],

    ],

    'form' => [

        'email' => [
            'label' => 'Электрондық пошта',
        ],

        'password' => [
            'label' => 'Құпия сөз',
        ],

        'remember' => [
            'label' => 'Мені есте сақтау',
        ],

        'actions' => [

            'authenticate' => [
                'label' => 'Кіру',
            ],

        ],

    ],

    'messages' => [

        'failed' => 'Қолданушы аты немесе құпиясөз дұрыс емес.',

    ],

    'notifications' => [

        'throttled' => [
            'title' => 'Слишком много попыток входа',
            'body' => 'Пожалуйста, попробуйте еще раз через :seconds секунд.',
        ],

    ],

];
