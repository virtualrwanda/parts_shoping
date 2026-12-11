const bookingForm = document.getElementById('booking-form');
if (bookingForm) {
    const number = new Intl.NumberFormat('en-US');
    function refreshBooking() {
        const listing = bookingForm.elements.listing_id.selectedOptions[0];
        if (!listing) return;
        const image = document.getElementById('machine-preview');
        image.src = listing.dataset.image;
        image.alt = listing.textContent;
        document.getElementById('machine-label').textContent = listing.textContent;
        document.getElementById('machine-type').textContent = listing.dataset.type;
        document.getElementById('hourly-rate').textContent = `${number.format(Number(listing.dataset.hour))} RWF/hour`;
        document.getElementById('daily-rate').textContent = `${number.format(Number(listing.dataset.day))} RWF/day`;
        const unit = bookingForm.elements.duration_unit.value;
        const rate = Number(unit === 'hours' ? listing.dataset.hour : listing.dataset.day);
        const duration = bookingForm.elements.duration.valueAsNumber;
        const valid = Number.isInteger(duration) && duration >= 1 && duration <= 10000;
        document.getElementById('booking-price').textContent = valid ? `${number.format(rate * duration)} RWF` : 'Enter a valid duration';
        document.getElementById('booking-calculation').textContent = valid ? `${number.format(rate)} RWF × ${duration} ${duration === 1 ? unit.slice(0, -1) : unit}` : 'Use a whole number between 1 and 10,000.';
    }
    bookingForm.addEventListener('input', refreshBooking);
    bookingForm.addEventListener('change', refreshBooking);
    refreshBooking();
}
