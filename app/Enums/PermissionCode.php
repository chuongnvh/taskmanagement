<?php

namespace App\Enums;

/**
 * 15 quyền trong bảng quyền theo vai trò (đặc tả F-USR-01).
 *
 * Bản đầu quyền CỐ ĐỊNH (phương án B): giá trị mặc định ở defaultRoles() được seeder nạp vào
 * permissions + role_permissions; mọi kiểm tra quyền đọc từ hai bảng đó qua User::hasPermission().
 * Sau này mở chức năng bật/tắt từng ô chỉ cần thêm màn hình sửa role_permissions.
 *
 * Phạm vi (dự án tham gia, quá trình mình làm trưởng nhóm) kiểm tra thêm ở Policy, không nằm ở đây.
 */
enum PermissionCode: string
{
    case OverviewView = 'overview.view';
    case BudgetView = 'budget.view';
    case ProcessClose = 'process.close';
    case TaskView = 'task.view';
    case TaskManage = 'task.manage';
    case TaskUpdateOwn = 'task.update_own';
    case DocumentView = 'document.view';
    case DocumentUpload = 'document.upload';
    case DocumentDelete = 'document.delete';
    case QaAsk = 'qa.ask';
    case QaAnswer = 'qa.answer';
    case QaReplaceAnswer = 'qa.replace_answer';
    case TimeLog = 'time.log';
    case TimeApprove = 'time.approve';
    case AdminManage = 'admin.manage';

    /** Nhóm hiển thị trong bảng quyền (permissions.group_code). */
    public function group(): string
    {
        return match ($this) {
            self::OverviewView, self::BudgetView => 'overview',
            self::ProcessClose => 'process',
            self::TaskView, self::TaskManage, self::TaskUpdateOwn => 'task',
            self::DocumentView, self::DocumentUpload, self::DocumentDelete => 'document',
            self::QaAsk, self::QaAnswer, self::QaReplaceAnswer => 'qa',
            self::TimeLog, self::TimeApprove => 'time',
            self::AdminManage => 'admin',
        };
    }

    /** Mã chữ để dịch (permissions.name_key), ví dụ permission.task_manage. */
    public function nameKey(): string
    {
        return 'permission.'.str_replace('.', '_', $this->value);
    }

    public function label(): string
    {
        return __($this->nameKey().'.label');
    }

    /** Ghi chú phạm vi khi quyền chỉ có hiệu lực ở một phần (ví dụ "quá trình mình"); null = không có. */
    public function scopeNote(RoleCode $role): ?string
    {
        if ($role !== RoleCode::Pm) {
            return null;
        }

        return match ($this) {
            self::BudgetView => __('permission.scope.led_projects'),
            self::ProcessClose, self::TaskManage, self::DocumentDelete, self::QaReplaceAnswer, self::TimeApprove => __('permission.scope.own_process'),
            default => null,
        };
    }

    /**
     * Vai trò có quyền này theo bảng ở đặc tả F-USR-01. Quản lý luôn có mọi quyền.
     *
     * @return list<RoleCode>
     */
    public function defaultRoles(): array
    {
        $all = [RoleCode::Admin, RoleCode::Pm, RoleCode::Member, RoleCode::Guest];
        $staff = [RoleCode::Admin, RoleCode::Pm, RoleCode::Member];
        $leads = [RoleCode::Admin, RoleCode::Pm];

        return match ($this) {
            self::OverviewView, self::TaskView, self::TaskUpdateOwn,
            self::DocumentView, self::DocumentUpload, self::QaAnswer, self::TimeLog => $staff,
            self::QaAsk => $all,
            self::BudgetView, self::ProcessClose, self::TaskManage,
            self::DocumentDelete, self::QaReplaceAnswer, self::TimeApprove => $leads,
            self::AdminManage => [RoleCode::Admin],
        };
    }
}
