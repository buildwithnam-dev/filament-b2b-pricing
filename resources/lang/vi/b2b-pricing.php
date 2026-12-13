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
            'invalid_amount' => 'Nhập số tiền hợp lệ với tối đa :decimals chữ số thập phân.',
            'invalid_percent' => 'Nhập phần trăm hợp lệ với tối đa 2 chữ số thập phân (ví dụ 15 hoặc 12.50).',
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

    'navigation' => [
        'group' => 'Bảng giá B2B',
    ],

    'labels' => [
        'deleted_record' => '(đã xóa)',
        'everyone' => 'Tất cả',
        'any_currency' => 'Mọi loại tiền',
    ],

    'resources' => [
        'customer_group' => [
            'label' => 'Nhóm khách hàng',
            'plural' => 'Nhóm khách hàng',
            'fields' => [
                'name' => 'Tên nhóm',
                'slug' => 'Slug',
                'description' => 'Mô tả',
                'is_default' => 'Nhóm mặc định',
                'sort' => 'Thứ tự',
                'members_count' => 'Thành viên',
                'price_lists_count' => 'Bảng giá',
            ],
            'members' => [
                'title' => 'Thành viên',
                'customer' => 'Khách hàng',
                'customer_type' => 'Loại',
                'attach' => 'Thêm khách hàng',
                'attach_description' => 'Nếu khách hàng đã thuộc nhóm khác, thao tác này sẽ chuyển họ sang nhóm hiện tại.',
                'detach' => 'Gỡ',
                'attached_notification' => 'Đã thêm khách hàng vào nhóm.',
            ],
        ],
        'price_list' => [
            'label' => 'Bảng giá',
            'plural' => 'Bảng giá',
            'sections' => [
                'general' => 'Thông tin chung',
                'target' => 'Đối tượng áp dụng',
                'rules' => 'Quy tắc & thời hạn',
            ],
            'fields' => [
                'name' => 'Tên bảng giá',
                'code' => 'Mã',
                'description' => 'Mô tả',
                'scope' => 'Phạm vi',
                'customer_group' => 'Nhóm khách hàng',
                'customer' => 'Khách hàng',
                'target' => 'Đối tượng',
                'currency' => 'Tiền tệ',
                'priority' => 'Độ ưu tiên',
                'is_active' => 'Kích hoạt',
                'starts_at' => 'Bắt đầu từ',
                'ends_at' => 'Kết thúc lúc',
                'items_count' => 'Sản phẩm',
                'validity' => 'Trạng thái',
            ],
            'items' => [
                'title' => 'Sản phẩm trong bảng giá',
                'priceable' => 'Sản phẩm',
                'adjustment_type' => 'Loại điều chỉnh',
                'adjustment' => 'Mức điều chỉnh',
                'value' => 'Giá trị',
                'value_percent_helper' => 'Phần trăm (0–100, tối đa 2 chữ số thập phân, ví dụ 15 hoặc 12.50)',
                'value_money_helper' => 'Số tiền theo đơn vị chính của :currency',
                'min_qty' => 'MOQ',
                'qty_step' => 'Bước SL',
                'tiers_count' => 'Bậc giá',
                'tiers' => 'Bậc số lượng',
                'tier_min_qty' => 'SL tối thiểu',
                'fixed_display' => 'Cố định :amount',
                'percent_off_display' => 'Giảm :percent%',
                'amount_off_display' => 'Giảm :amount',
            ],
        ],
    ],

    'preview' => [
        'action_label' => 'Xem thử giá',
        'modal_heading' => 'Xem thử giá B2B',
        'submit' => 'Tính giá',
        'fields' => [
            'customer' => 'Khách hàng (tùy chọn)',
            'priceable' => 'Sản phẩm',
            'quantity' => 'Số lượng',
            'at' => 'Thời điểm',
            'currency' => 'Tiền tệ',
        ],
        'result' => [
            'unit_price' => 'Đơn giá',
            'line_total' => 'Thành tiền',
            'source' => 'Nguồn giá',
            'price_list' => 'Bảng giá',
            'tier' => 'Bậc giá',
            'violations' => 'Cảnh báo số lượng',
            'explain' => 'Các bước tính giá',
            'none' => 'Không có',
            'tier_label' => 'SL ≥ :min_qty',
        ],
    ],

    'install' => [
        'next_steps' => 'Các bước tiếp theo:',
        'step_contracts' => '1. Triển khai Priceable (kèm InteractsWithB2BPricing) và B2BCustomer (kèm HasB2BPricing) trên model của bạn.',
        'step_config' => '2. Khai báo model khách hàng và sản phẩm trong config/b2b-pricing.php.',
        'step_plugin' => '3. Đăng ký B2BPricingPlugin::make() trong Filament PanelProvider của bạn.',
    ],
];
