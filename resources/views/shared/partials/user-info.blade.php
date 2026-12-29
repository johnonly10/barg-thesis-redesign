@php
    $details = ['Full Name' => $user->name, 'Phone Number' => $user->phone_number, 'Email' => $user->email];

    if ($user->role === 'student') {
        $details += ['Year Level' => $user->year_level, 'Department' => $user->college?->name, 'Course' => $user->course?->name];
    }
@endphp

<section class="wg-box">
    <h2>{{ ['student' => 'User Details', 'employee' => 'Employee Information'][$user->role] ?? 'Non-Employee Information' }}</h2>
    <dl class="detail-list">
        @foreach ($details as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value ?? '—' }}</dd></div>
        @endforeach
    </dl>
</section>
