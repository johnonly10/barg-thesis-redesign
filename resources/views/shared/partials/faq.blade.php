{{-- Answers follow the rules that the shop and the reservations really apply. `topic` limits them to 'order' or 'facility'. --}}
@php
    $order = [
        'How do I order and pay?' => 'Add products to your cart and choose a pick-up day from Monday to Thursday, at least three days ahead. You pay at the cashier when you pick up your order, so nothing is charged online.',
        'What if I cannot pick up my order?' => 'Nothing is paid until you pick up. An order that is not picked up on its date can be canceled by BaRG. If you need to change something before that, send us a message.',
    ];
    $facility = [
        'How do I reserve a facility?' => 'Sign in, choose the facility, your dates and the rate, and upload the requested document. BaRG checks it and you can follow the status in your account.',
        'When do I have to pay for a reservation?' => 'At least two weeks before the first day. Reservations that are still unpaid by then are canceled automatically.',
        'Are there extra charges?' => 'The summary before you confirm lists the rate, every add-on and any refundable fee separately. Each facility page shows its rules and requirements.',
    ];
    $questions = match ($topic ?? null) {
        'order' => $order,
        'facility' => $facility,
        default => $order + $facility,
    };
@endphp

<div class="faq">
    @foreach ($questions as $question => $answer)
        <details name="faq">
            <summary>{{ $question }}</summary>
            <p>{{ $answer }}</p>
        </details>
    @endforeach
</div>
<p class="faq__more">Another question? <a href="{{ route('home.contact') }}">Send BaRG a message</a>.</p>
