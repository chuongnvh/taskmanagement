<?php

namespace App\Livewire\Overview;

use App\Enums\PermissionCode;
use App\Support\ProjectOverview;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * F-PRJ-01 Tổng quan (màn hình chính), theo bản thiết kế "Tổng quan".
 * Không làm (ngoài đặc tả): "Kết luận nhanh", "Xuất báo cáo PDF", "Mốc quan trọng sắp tới".
 * Số tiền chỉ hiện với người có quyền xem chi phí (budget.view); Nhân viên không thấy cột Ngân sách.
 */
class Index extends Component
{
    use AuthorizesRequests;

    public function boot(): void
    {
        $this->authorize(PermissionCode::OverviewView->value);
    }

    #[Computed]
    public function data(): array
    {
        return (new ProjectOverview(auth()->user()))->build();
    }

    public function render()
    {
        return view('livewire.overview.index')->title(__('nav.overview'));
    }
}
