<?php

namespace App;

// Nơi tập trung các hằng số dùng chung trong toàn dự án.
class Constants
{
    // Các lựa chọn kích thước phân trang được hệ thống hỗ trợ.
    const PAGE_SIZE = [
        10,
        20,
        50,
        100,
    ];

    // Index mặc định trong mảng PAGE_SIZE.
    const PAGE_SIZE_DEFAULT = 1;

    // Số phần tử mặc định mỗi trang.
    const PER_PAGE_NUMBER = self::PAGE_SIZE[3];

    const NUMBER_PAGE = 15;

    // Một vài hằng số mẫu cho tên bảng.
    const AS_TABLE_NAME_NOTE = 'note';
    const AS_TABLE_NAME_NOTE1 = 'note1';

    // Hướng sắp xếp tăng dần.
    const ORDER_DIR_ASC = 'asc';

    // Hướng sắp xếp giảm dần.
    const ORDER_DIR_DESC = 'desc';

    // Cờ đánh dấu bản ghi đã xóa mềm/logic.
    const DELETE_FLAG_DELETED = 1;

    // Cờ đánh dấu bản ghi chưa bị xóa.
    const DELETE_FLAG_UNDELETED = 0;
}
