<?php

return [

    'builder' => [

        'actions' => [

            'clone' => [
                'label' => 'Дублировать',
            ],

            'add' => [
                'label' => 'Добавить к :label',
            ],

            'add_between' => [
                'label' => 'Вставить между',
            ],

            'delete' => [
                'label' => 'Удалить',
            ],

            'reorder' => [
                'label' => 'Переместить',
            ],

            'move_down' => [
                'label' => 'Переместить вниз',
            ],

            'move_up' => [
                'label' => 'Переместить вверх',
            ],

            'collapse' => [
                'label' => 'Свернуть',
            ],

            'expand' => [
                'label' => 'Развернуть',
            ],

            'collapse_all' => [
                'label' => 'Свернуть все',
            ],

            'expand_all' => [
                'label' => 'Развернуть все',
            ],

        ],

    ],

    'checkbox_list' => [

        'actions' => [

            'deselect_all' => [
                'label' => 'Таңдауды алып тастау',
            ],

            'select_all' => [
                'label' => 'Барлығын таңдау',
            ],

        ],

    ],

    'file_upload' => [

        'editor' => [

            'actions' => [

                'cancel' => [
                    'label' => 'Отмена',
                ],

                'drag_crop' => [
                    'label' => 'Режим "кадрирование"',
                ],

                'drag_move' => [
                    'label' => 'Режим "перемещение"',
                ],

                'flip_horizontal' => [
                    'label' => 'Отразить по горизонтали',
                ],

                'flip_vertical' => [
                    'label' => 'Отразить по вертикали',
                ],

                'move_down' => [
                    'label' => 'Переместить вниз',
                ],

                'move_left' => [
                    'label' => 'Переместить влево',
                ],

                'move_right' => [
                    'label' => 'Переместить вправо',
                ],

                'move_up' => [
                    'label' => 'Переместить вверх',
                ],

                'reset' => [
                    'label' => 'Сбросить',
                ],

                'rotate_left' => [
                    'label' => 'Повернуть влево',
                ],

                'rotate_right' => [
                    'label' => 'Повернуть вправо',
                ],

                'set_aspect_ratio' => [
                    'label' => 'Соотношение сторон :ratio',
                ],

                'save' => [
                    'label' => 'Сохранить',
                ],

                'zoom_100' => [
                    'label' => 'Увеличить до 100%',
                ],

                'zoom_in' => [
                    'label' => 'Увеличить',
                ],

                'zoom_out' => [
                    'label' => 'Уменьшить',
                ],

            ],

            'fields' => [

                'height' => [
                    'label' => 'Высота',
                    'unit' => 'px',
                ],

                'rotation' => [
                    'label' => 'Вращение',
                    'unit' => 'град',
                ],

                'width' => [
                    'label' => 'Ширина',
                    'unit' => 'px',
                ],

                'x_position' => [
                    'label' => 'X',
                    'unit' => 'px',
                ],

                'y_position' => [
                    'label' => 'Y',
                    'unit' => 'px',
                ],

            ],

            'aspect_ratios' => [

                'label' => 'Соотношения сторон',

                'no_fixed' => [
                    'label' => 'Свободное',
                ],

            ],

            'svg' => [

                'messages' => [
                    'confirmation' => 'Не рекомендуется редактировать SVG-файлы, поскольку при масштабировании может быть потеряно качество.\n Уверены, что хотите продолжить?',
                    'disabled' => 'Редактирование SVG-файлов заблокировано, поскольку при масштабировании может быть потеряно качество.',
                ],

            ],

        ],

    ],

    'key_value' => [

        'actions' => [

            'add' => [
                'label' => 'Добавить строку',
            ],

            'delete' => [
                'label' => 'Удалить строку',
            ],

            'reorder' => [
                'label' => 'Переместить строку',
            ],

        ],

        'fields' => [

            'key' => [
                'label' => 'Ключ',
            ],

            'value' => [
                'label' => 'Значение',
            ],

        ],

    ],

    'markdown_editor' => [

        'toolbar_buttons' => [
            'attach_files' => 'Прикрепить файлы',
            'blockquote' => 'Цитата',
            'bold' => 'Жирный',
            'bullet_list' => 'Маркировочный список',
            'code_block' => 'Код',
            'heading' => 'Заголовок',
            'italic' => 'Курсив',
            'link' => 'Ссылка',
            'ordered_list' => 'Нумерованный список',
            'redo' => 'Вернуть',
            'strike' => 'Зачеркнутый',
            'table' => 'Таблица',
            'undo' => 'Отменить',
        ],

    ],

    'radio' => [

        'boolean' => [
            'true' => 'Да',
            'false' => 'Нет',
        ],

    ],

    'repeater' => [

        'actions' => [

            'add' => [
                'label' => 'Добавить к :label',
            ],

            'add_between' => [
                'label' => 'Добавить между',
            ],

            'delete' => [
                'label' => 'Удалить',
            ],

            'clone' => [
                'label' => 'Дублировать',
            ],

            'reorder' => [
                'label' => 'Переместить',
            ],

            'move_down' => [
                'label' => 'Переместить вниз',
            ],

            'move_up' => [
                'label' => 'Переместить вверх',
            ],

            'collapse' => [
                'label' => 'Свернуть',
            ],

            'expand' => [
                'label' => 'Развернуть',
            ],

            'collapse_all' => [
                'label' => 'Свернуть все',
            ],

            'expand_all' => [
                'label' => 'Развернуть все',
            ],

        ],

    ],

    'rich_editor' => [

        'dialogs' => [

            'link' => [

                'actions' => [
                    'link' => 'Сілтеме',
                    'unlink' => 'Сілтемені жою',
                ],

                'label' => 'URL',

                'placeholder' => 'URL мекенжайын енгізіңіз',

            ],

        ],

        'toolbar_buttons' => [
            'attach_files' => 'Файлдарды тіркеу',
            'blockquote' => 'Цитата',
            'bold' => 'Жирный',
            'bullet_list' => 'Маркировочный список',
            'code_block' => 'Код',
            'h1' => 'Название',
            'h2' => 'Заголовок',
            'h3' => 'Подзаголовок',
            'italic' => 'Курсив',
            'link' => 'Ссылка',
            'ordered_list' => 'Нумерованный список',
            'redo' => 'Повторить',
            'strike' => 'Зачеркнутый',
            'underline' => 'Подчеркнутый',
            'undo' => 'Отменить',
        ],

    ],

    'select' => [

        'actions' => [

            'create_option' => [

                'modal' => [

                    'heading' => 'Создать',

                    'actions' => [

                        'create' => [
                            'label' => 'Создать',
                        ],
                        'create_another' => [
                            'label' => 'Создать еще один',
                        ],

                    ],

                ],

            ],

            'edit_option' => [

                'modal' => [

                    'heading' => 'Өзгерту',

                    'actions' => [

                        'save' => [
                            'label' => 'Сақтау',
                        ],

                    ],

                ],

            ],

        ],

        'boolean' => [
            'true' => 'Иә',
            'false' => 'Жоқ',
        ],

        'loading_message' => 'Жүктеу...',

        'max_items_message' => 'Тек :count таңдауңа болады.',

        'no_search_results_message' => 'Сұрауыңызға сәйкес келетін опциялар жоқ..',

        'placeholder' => 'Тізімнен таңдаңыз',

        'searching_message' => 'Іздеу...',

        'search_prompt' => 'Іздеу үшін мәтінді енгізіңіз...',

    ],

    'tags_input' => [
        'placeholder' => 'Новый тег',
    ],

    'text_input' => [

        'actions' => [

            'hide_password' => [
                'label' => 'Құпия сөзді жасыру',
            ],

            'show_password' => [
                'label' => 'Құпия сөзді көрсету',
            ],

        ],

    ],

    'toggle_buttons' => [

        'boolean' => [
            'true' => 'Иә',
            'false' => 'Жоқ',
        ],

    ],

    'wizard' => [

        'actions' => [

            'previous_step' => [
                'label' => 'Артқа',
            ],

            'next_step' => [
                'label' => 'Алдыға',
            ],

        ],

    ],

];
