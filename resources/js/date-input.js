/*
| Ô nhập ngày theo ngôn ngữ đang chọn (KT-11), dùng trong <x-date-input>.
| - Ô chữ hiện ngày theo mẫu của ngôn ngữ (d/m/Y, m/d/Y, Y/m/d), gõ tay được theo đúng mẫu đó.
| - Giá trị trao đổi với Livewire (qua x-modelable) luôn là yyyy-mm-dd.
| - Thư viện flatpickr (giấy phép MIT).
*/
import flatpickr from 'flatpickr';
import { Vietnamese } from 'flatpickr/dist/esm/l10n/vn.js';
import { Japanese } from 'flatpickr/dist/esm/l10n/ja.js';
import 'flatpickr/dist/flatpickr.min.css';

const ISO = 'Y-m-d';
const LOCALES = {
    // Tên tháng ngắn gọn ("Tháng 12" thay cho "Tháng mười hai") để đầu lịch đủ chỗ cho ô năm.
    vi: {
        ...Vietnamese,
        months: {
            shorthand: Array.from({ length: 12 }, (_, i) => `Th${i + 1}`),
            longhand: Array.from({ length: 12 }, (_, i) => `Tháng ${i + 1}`),
        },
    },
    ja: Japanese,
};

const parseIso = (value) => (value ? flatpickr.parseDate(value, ISO) : null);
const toIso = (date) => (date ? flatpickr.formatDate(date, ISO) : '');

const dateInput = (config) => ({
    value: '',
    picker: null,

    init() {
        this.picker = flatpickr(this.$refs.input, {
            dateFormat: config.format,
            allowInput: true,
            disableMobile: true,
            // Tuần bắt đầu từ Thứ Hai ở mọi ngôn ngữ, giống cách hệ thống tính ngày làm việc.
            locale: { ...(LOCALES[config.locale] ?? {}), firstDayOfWeek: 1 },
            minDate: parseIso(config.min),
            maxDate: parseIso(config.max),
            onChange: (dates) => {
                const iso = toIso(dates[0]);
                if (iso !== this.value) this.value = iso;
            },
            // Gõ tay rồi xóa trắng: báo giá trị rỗng cho máy chủ.
            onClose: () => {
                if (this.$refs.input.value.trim() === '' && this.value !== '') this.value = '';
            },
        });

        this.show(this.value);
        // Máy chủ đổi giá trị (đặt lại biểu mẫu, bấm Sửa một dòng…): cập nhật ô chữ.
        this.$watch('value', (v) => this.show(v));
    },

    show(iso) {
        if (iso === toIso(this.picker.selectedDates[0])) return;
        iso ? this.picker.setDate(parseIso(iso), false) : this.picker.clear(false);
    },

    destroy() {
        this.picker?.destroy();
    },
});

// Alpine do Livewire nạp; đăng ký trước khi Alpine chạy, hoặc ngay nếu Alpine đã sẵn.
if (window.Alpine) {
    window.Alpine.data('dateInput', dateInput);
} else {
    document.addEventListener('alpine:init', () => window.Alpine.data('dateInput', dateInput));
}
