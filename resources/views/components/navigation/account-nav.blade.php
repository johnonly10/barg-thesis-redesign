{{-- Menu beside the pages of the customer's account. Directors have no customer pages. --}}
@if (in_array(Auth::user()->utype, ['USR', 'ADM']))
    <nav class="account-nav" aria-label="Account">
        <x-navigation.account-links link-class="account-nav__link" />
    </nav>
@endif
