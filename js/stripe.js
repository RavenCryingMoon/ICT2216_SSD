document.addEventListener("DOMContentLoaded", function() {
    var stripe = Stripe('pk_test_51HBeR6I1yleQ69t1ICqFIha20E72HaVKWUPcbggzKnaPZvag51gBJfLMoCTopWeAheKm7ZYaJuKMrNXRNw1nsDFF00nq5b0fDI');
    var elements = stripe.elements();

    var card = elements.create('card');
    card.mount('#card-element');

    var form = document.getElementById('payment-form');
    form.addEventListener('submit', function(event) {
        event.preventDefault();

        stripe.createToken(card).then(function(result) {
            if (result.error) {
                console.error(result.error.message);
            } else {
                var hiddenInput = document.createElement('input');
                hiddenInput.setAttribute('type', 'hidden');
                hiddenInput.setAttribute('name', 'stripeToken');
                hiddenInput.setAttribute('value', result.token.id);
                form.appendChild(hiddenInput);

                form.submit();
            }
        });
    });
});