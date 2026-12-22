<?php

declare(strict_types=1);

return [
    '403' => 'You are not allowed to do this.',
    '404' => 'The record does not exist.',
    '409' => 'The operation cannot be done because the record has changed meanwhile or something depends on it.',
    '412' => 'The record has changed meanwhile. The saved changes are filled into the form and your edits stay; where they differ, it is marked. Check the form and save again.',
    '428' => 'The edit cannot be saved without the version of its form. Open the form again.',
    'tenant' => 'First choose the organization the record should be saved in.',
];
