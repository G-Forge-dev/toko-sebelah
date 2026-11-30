document.addEventListener('livewire:init', () => {
    Livewire.on('snap-token', ({ token, paymentUrl }) => {
        if (! window.snap) {
            window.location.href = paymentUrl;

            return;
        }

        window.snap.pay(token, {
            onSuccess: () => { window.location.href = `${paymentUrl}?payment=success`; },
            onPending: () => { window.location.href = `${paymentUrl}?payment=pending`; },
            onError: () => { window.location.href = `${paymentUrl}?payment=error`; },
            onClose: () => { window.location.href = paymentUrl; },
        });
    });
});
