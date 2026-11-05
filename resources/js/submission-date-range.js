import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';
import 'flatpickr/dist/flatpickr.min.css';

flatpickr.localize(Indonesian);

const INPUT_CLASSES = [
    'w-full',
    'min-w-[220px]',
    'cursor-pointer',
    'rounded-xl',
    'border',
    'border-slate-200',
    'bg-white',
    'py-3',
    'pl-10',
    'pr-10',
    'text-sm',
    'text-slate-700',
    'outline-none',
    'focus:border-blue-500',
    'focus:ring-2',
    'focus:ring-blue-100',
].join(' ');

document.addEventListener('alpine:init', () => {
    window.Alpine.data('submissionDateRange', (config = {}) => ({
        picker: null,
        hasSelection: Boolean(config.start && config.end),

        init() {
            this.$nextTick(() => {
                this.picker = flatpickr(this.$refs.input, {
                    mode: 'range',
                    locale: 'id',
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'd M Y',
                    altInputClass: INPUT_CLASSES,
                    defaultDate: [config.start, config.end].filter(Boolean),
                    onChange: (selectedDates) => {
                        this.hasSelection = selectedDates.length > 0;

                        if (selectedDates.length === 2) {
                            this.$wire.call(
                                'setDateRange',
                                this.toDateString(selectedDates[0]),
                                this.toDateString(selectedDates[1]),
                            );

                            return;
                        }

                        if (selectedDates.length === 0) {
                            this.$wire.call('setDateRange', '', '');
                        }
                    },
                    onClose: (selectedDates, _dateString, instance) => {
                        if (selectedDates.length === 1) {
                            instance.clear();
                            this.hasSelection = false;
                        }
                    },
                });
            });
        },

        clear() {
            this.picker?.clear();
            this.hasSelection = false;
            this.$wire.call('setDateRange', '', '');
        },

        reset() {
            this.picker?.clear();
            this.hasSelection = false;
        },

        destroy() {
            this.picker?.destroy();
        },

        toDateString(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');

            return `${year}-${month}-${day}`;
        },
    }));
});
