/**
 * Booking form: month switch, day + slot selection and the live summary.
 * The form also works without JavaScript (plain radio inputs), this only improves the experience.
 */
export function bookingForm({
    month = 0,
    date = null,
    slot = null,
    course = null,
    courses = {},
    priceUrl = null,
} = {}) {
    return {
        month,
        date,
        slot,
        course,
        courses,
        priceUrl,
        bundlePrices: {},

        submitVisible: false,
        rulesOpen: false,

        init() {
            // A form shown again after a validation error may already contain the contact.
            this.checkBundlePrice();

            // The mobile progress bar hides once the submit button is on the screen.
            if (this.$refs.submit && 'IntersectionObserver' in window) {
                new IntersectionObserver(([entry]) => (this.submitVisible = entry.isIntersecting)).observe(
                    this.$refs.submit,
                );
            }
        },

        /** The first step that still needs an answer (ref name). */
        get nextStep() {
            if (!this.course) {
                return 'courseStep';
            }
            if (!this.date) {
                return 'dateStep';
            }
            if (!this.slot) {
                return 'slots';
            }

            return 'contactStep';
        },

        continueBooking() {
            this.$refs[this.nextStep]?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },

        get shortDate() {
            if (!this.date) {
                return null;
            }

            return new Date(`${this.date}T12:00:00`).toLocaleDateString('sk-SK', {
                weekday: 'short',
                day: 'numeric',
                month: 'numeric',
            });
        },

        /**
         * Asks the server for the bundle price of the typed e-mail or phone (the price is always
         * recalculated when the booking is saved; this only shows it in advance).
         */
        async checkBundlePrice() {
            const email = this.$root.querySelector('[name="email"]')?.value.trim() ?? '';
            const phone = this.$root.querySelector('[name="phone"]')?.value.trim() ?? '';

            if (!this.priceUrl || (email === '' && phone === '')) {
                this.bundlePrices = {};
                return;
            }

            try {
                const response = await fetch(this.priceUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({
                        email,
                        phone,
                        _token: this.$root.querySelector('[name="_token"]')?.value,
                    }),
                });
                this.bundlePrices = response.ok ? ((await response.json()).prices ?? {}) : {};
            } catch {
                this.bundlePrices = {};
            }
        },

        priceOf(courseId) {
            return this.bundlePrices[courseId] ?? this.courses[courseId]?.price ?? null;
        },

        get hasBundlePrice() {
            return this.bundlePrices[this.course] !== undefined;
        },

        selectDay(day) {
            if (this.date !== day) {
                this.slot = null;
            }
            this.date = day;
            this.$nextTick(() => this.$refs.slots?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));
        },

        get selectedCourse() {
            return this.courses[this.course] ?? null;
        },

        /** Time of the chosen workshop in a part of the day, e.g. "9:00 – 11:00". */
        slotTime(slot) {
            return (this.selectedCourse ?? Object.values(this.courses)[0])?.times[slot] ?? '';
        },

        get dateLabel() {
            if (!this.date) {
                return null;
            }

            const label = new Date(`${this.date}T12:00:00`).toLocaleDateString('sk-SK', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            });

            return label.charAt(0).toUpperCase() + label.slice(1);
        },
    };
}
