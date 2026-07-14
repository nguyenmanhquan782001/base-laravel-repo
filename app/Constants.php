<?php

namespace App;

class Constants
{
    const PAGE_SIZE = [
        10,
        20,
        50,
        100,
    ];

    const PAGE_SIZE_DEFAULT = 1;

    const PER_PAGE_NUMBER = self::PAGE_SIZE[3];

    const AS_TABLE_NAME_NOTE = 'note';
    const AS_TABLE_NAME_NOTE1 = 'note1';

    const ORDER_DIR_ASC = 'asc';

    const ORDER_DIR_DESC = 'desc';

    const DELETE_FLAG_DELETED = 1;

    const DELETE_FLAG_UNDELETED = 0;
}
