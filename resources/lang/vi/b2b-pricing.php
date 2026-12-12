<?php

declare(strict_types=1);

return [
    'enums' => [
        'price_list_scope' => [
            'all' => 'Tất cả khách hàng',
            'group' => 'Nhóm khách hàng',
            'customer' => 'Khách hàng cụ thể',
        ],
        'adjustment_type' => [
            'fixed' => 'Giá cố định',
            'percent_off' => 'Giảm theo phần trăm',
            'amount_off' => 'Giảm theo số tiền',
        ],
        'price_source' => [
            'base' => 'Giá gốc',
            'customer' => 'Bảng giá khách hàng',
            'group' => 'Bảng giá nhóm',
            'all' => 'Bảng giá chung',
        ],
        'rounding_mode' => [
            'half_up' => 'Làm tròn lên khi ở giữa',
            'half_even' => 'Làm tròn chẵn',
            'up' => 'Làm tròn lên',
            'down' => 'Làm tròn xuống',
        ],
        'quantity_violation' => [
            'below_minimum' => 'Dưới số lượng đặt tối thiểu',
            'invalid_step' => 'Sai bước số lượng',
        ],
    ],

    'statuses' => [
        'active' => 'Đang áp dụng',
        'scheduled' => 'Chờ hiệu lực',
        'expired' => 'Đã hết hạn',
        'inactive' => 'Tạm ngưng',
    ],

    'validation' => [
        'price_list' => [
            'scope_required' => 'Phải chọn phạm vi bảng giá.',
            'group_required' => 'Phải chọn nhóm khách hàng khi phạm vi là nhóm.',
            'customer_not_allowed' => 'Không được chọn khách hàng khi phạm vi không phải khách hàng.',
            'customer_required' => 'Phải chọn khách hàng khi phạm vi là khách hàng.',
            'group_not_allowed' => 'Không được chọn nhóm khi phạm vi không phải nhóm.',
            'targets_not_allowed' => 'Không được chọn nhóm hoặc khách hàng khi phạm vi là tất cả.',
            'ends_before_starts' => 'Ngày kết thúc phải sau ngày bắt đầu.',
            'currency_null_with_bound_rows' => 'Không thể đặt tiền tệ là mọi loại khi còn dòng giảm giá cố định hoặc theo số tiền.',
        ],
        'item' => [
            'percent_out_of_range' => 'Phần trăm giảm phải từ 0 đến 10000 điểm cơ bản (0% đến 100%).',
            'negative_value' => 'Giá trị phải lớn hơn hoặc bằng 0.',
            'min_qty' => 'Số lượng tối thiểu phải ít nhất là 1.',
            'qty_step' => 'Bước số lượng phải ít nhất là 1.',
            'currency_agnostic_bound_type' => 'Bảng giá không phân biệt tiền tệ chỉ cho phép giảm theo phần trăm.',
        ],
        'tier' => [
            'min_qty' => 'Số lượng tối thiểu của bậc giá phải ít nhất là 2.',
        ],
        'customer_group' => [
            'has_price_lists' => 'Không thể xóa nhóm khách hàng đang có bảng giá.',
        ],
    ],

    'explain' => [
        'none' => 'Không có',
        'base_price' => 'Giá gốc: :price (:label)',
        'customer_group' => 'Nhóm khách hàng: :group',
        'candidate_lists' => 'Bảng giá ứng viên: :lists',
        'strategy' => 'Chiến lược: :strategy → :winner',
        'tier' => 'Bậc số lượng: SL ≥ :min_qty → :adjustment',
        'item_adjustment' => 'Điều chỉnh: :adjustment',
        'unit_price' => 'Đơn giá: :unit × :qty = :total',
        'quantity_rules_ok' => 'Quy tắc số lượng: Tối thiểu :min_qty, bước :step → Hợp lệ',
        'quantity_rules_violation' => 'Quy tắc số lượng: Tối thiểu :min_qty, bước :step → :violations (hợp lệ tiếp theo: :next_valid)',
        'adjustment_fixed' => 'Giá cố định :amount',
        'adjustment_percent_off' => 'Giảm :percent',
        'adjustment_amount_off' => 'Giảm :amount',
    ],
];
