{{-- Pages, account links and contact details that really exist; the pages are the same as in the navigation bar. --}}
<footer class="site-footer">
    <div class="container">
        <div class="site-footer__grid">
            <div>
                <a href="{{ route('home.index') }}" class="site-footer__logo">BaRG.</a>
                <p>The Business and Resource Generation (BaRG) Unit has been a cornerstone of our campus community for
                    years, offering a wide range of resources, items, and rentals.</p>
                <div class="site-footer__social">
                    <a href="https://www.facebook.com/obarg.cvsu/" target="_blank" rel="noopener" aria-label="Facebook">
                        <i class="fa-brands fa-facebook-f" aria-hidden="true"></i>
                    </a>
                    <a href="https://www.youtube.com/channel/UC6p5srphejusQzaulrxmtow" target="_blank" rel="noopener" aria-label="YouTube">
                        <i class="fa-brands fa-youtube" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            <nav aria-label="Pages">
                <h2>Explore</h2>
                <ul>
                    @foreach (config('site.pages') as [$label, $route])
                        <li><a href="{{ route($route) }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <nav aria-label="Account">
                <h2>Account</h2>
                <ul>
                    @guest
                        <li><a href="{{ route('login') }}">Sign In</a></li>
                        <li><a href="{{ route('register') }}">Create Account</a></li>
                    @elseif (Auth::user()->utype === 'USR')
                        <li><a href="{{ route('user.index') }}">Dashboard</a></li>
                        <li><a href="{{ route('user.orders') }}">Orders</a></li>
                        <li><a href="{{ route('user.reservations') }}">Facility Reservation</a></li>
                        <li><a href="{{ route('user.wishlist') }}">Wishlist</a></li>
                    @else
                        <li><a href="{{ route('admin.index') }}">Admin Panel</a></li>
                    @endguest
                    <li><a href="{{ route('cart.index') }}">Cart</a></li>
                </ul>
            </nav>

            <div>
                <h2>Contact Us</h2>
                <ul class="site-footer__contact">
                    <li><i class="fa-regular fa-location-dot" aria-hidden="true"></i>
                        <span>Cavite State University - Don Severino Delas Alas Campus, Indang, Cavite (5VXJ+4H)</span></li>
                    <li><i class="fa-regular fa-envelope" aria-hidden="true"></i>
                        <a href="mailto:barg@gmail.com">barg@gmail.com</a></li>
                </ul>
            </div>
        </div>

        <div class="site-footer__bottom">
            <p>&copy; {{ date('Y') }} Business and Resource Generation Unit. All Rights Reserved.</p>
        </div>
    </div>
</footer>
