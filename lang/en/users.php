<?php

declare(strict_types=1);

return [
    'fields' => [
        'id' => 'ID',
        'full_name' => 'Full name',
        'name' => 'Name',
        'middle_name' => 'Middle name',
        'surname' => 'Surname',
        'login' => 'Login',
        'type' => 'Type',
        'member_name' => 'Member',
        'member_id' => 'Member ID',
        'birthday' => 'Birthday',
        'email' => 'E-mail',
        'phone' => 'Phone',
        'jabber' => 'Jabber',
        'icq' => 'ICQ',
        'pre_title' => 'Title before the name',
        'post_title' => 'Title after the name',
        'password' => 'Password',
        'generate_password' => 'Generate a one-time password',
    ],
    'help' => [
        'login' => '5 to 20 characters, lowercase letters without accents and digits, starting with a letter.',
        'generate_password' => 'The password is shown once after saving. The user changes it when signing in for the first time.',
    ],
    'validation' => [
        'weak_password' => 'The password is too weak. Add digits, capital letters or other characters.',
        'username' => 'The username may have only lowercase letters without accents and digits and starts with a letter.',
    ],
    'kinds' => [
        'main_user' => 'main',
        'other' => 'other',
    ],
];
