'use strict';

document.addEventListener('DOMContentLoaded', () => {
    console.log('SecureSlot application initialized.');
    document.addEventListener('submit', handleAjaxForms);
});

async function handleAjaxForms(event) {
    const bookingForm = event.target.closest('form[data-ajax-booking]');
    const cancelForm = event.target.closest('form[data-ajax-cancel]');
    const form = bookingForm || cancelForm;
    if (!form) return;

    event.preventDefault();
    const button = form.querySelector('button[type="submit"], button:not([type])');
    if (button?.disabled) return;
    const originalText = button?.textContent;
    if (button) {
        button.disabled = true;
        button.textContent = bookingForm ? 'Booking…' : 'Cancelling…';
    }

    const formData = new FormData(form);
    const csrf = formData.get('_token') || '';
    const payload = Object.fromEntries(formData.entries());
    const url = bookingForm ? '/api/bookings' : `/api/bookings/${encodeURIComponent(form.dataset.bookingId)}`;

    try {
        const response = await fetch(url, {
            method: bookingForm ? 'POST' : 'DELETE',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrf
            },
            body: JSON.stringify(payload)
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) {
            const message = result?.error?.message || `Request failed (${response.status}).`;
            showNotice(message, 'danger');
            if (button) {
                button.disabled = false;
                button.textContent = originalText;
            }
            return;
        }

        showNotice(result.message || 'Done.', 'success');
        if (bookingForm) {
            const card = form.closest('.card');
            form.innerHTML = '<div class="alert alert-success mb-0">Appointment booked successfully. <a href="/my-bookings">View my appointments</a></div>';
            card?.querySelector('.text-secondary')?.classList.add('text-success');
        } else {
            const row = form.closest('tr');
            if (row) {
                const statusCell = row.querySelector('td:nth-child(4)');
                if (statusCell) statusCell.innerHTML = '<span class="badge text-bg-secondary">Cancelled</span>';
                form.remove();
            }
        }
    } catch (error) {
        showNotice('Network error. Please try again.', 'danger');
        if (button) {
            button.disabled = false;
            button.textContent = originalText;
        }
    }
}

function showNotice(message, type) {
    let region = document.getElementById('ajax-notices');
    if (!region) {
        region = document.createElement('div');
        region.id = 'ajax-notices';
        region.setAttribute('aria-live', 'polite');
        const main = document.querySelector('main.container') || document.body;
        main.prepend(region);
    }
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.setAttribute('role', 'alert');
    alert.append(document.createTextNode(message));
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close';
    close.setAttribute('aria-label', 'Close');
    close.addEventListener('click', () => alert.remove());
    alert.append(close);
    region.replaceChildren(alert);
}
