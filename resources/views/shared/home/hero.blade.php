{{-- Welcome picture of the homepage, followed by the slides that the administrator manages. --}}
<section id="hero-carousel" @class(['hero', 'carousel slide carousel-fade' => $slides->isNotEmpty()]) aria-label="Welcome"
    @if ($slides->isNotEmpty()) data-bs-ride="carousel" data-bs-interval="7000" @endif>
    <div class="carousel-inner">
        <div class="hero__slide carousel-item active">
            <img class="hero__image" src="{{ asset('images/campus-1920.webp') }}" alt="" width="1920" height="1280" fetchpriority="high"
                srcset="{{ asset('images/campus-960.webp') }} 960w, {{ asset('images/campus-1920.webp') }} 1920w" sizes="(max-width: 700px) 150vw, 100vw">
            <div class="container hero__content">
                <h1 class="hero__title">Campus essentials and spaces, all in one place</h1>
                <p class="hero__text">Shop uniforms, souvenirs and supplies, or reserve a campus facility, with the Business and
                    Resource Generation Unit of Cavite State University.</p>
                <div class="hero__actions">
                    <a href="{{ route('shop.index') }}" class="btn btn-accent btn-lg">Shop Products</a>
                    <a href="{{ route('user.facilities.index') }}" class="btn btn-glass btn-lg">Explore Facilities</a>
                </div>
            </div>
        </div>

        @foreach ($slides as $slide)
            <div class="hero__slide carousel-item">
                <img class="hero__image" src="{{ asset('uploads/slides/' . $slide->image) }}" alt="" width="1920" height="1080" fetchpriority="low">
                <div class="container hero__content">
                    <h2 class="hero__title">{{ $slide->title }}</h2>
                    <p class="hero__text">{{ $slide->subtitle }}</p>
                    <div class="hero__actions">
                        <a href="{{ $slide->link }}" class="btn btn-accent btn-lg">{{ $slide->tagline }}</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($slides->isNotEmpty())
        <div class="carousel-indicators">
            @for ($i = 0; $i <= $slides->count(); $i++)
                <button type="button" data-bs-target="#hero-carousel" data-bs-slide-to="{{ $i }}" @class(['active' => $i === 0])
                    @if ($i === 0) aria-current="true" @endif aria-label="Slide {{ $i + 1 }}"></button>
            @endfor
        </div>
    @endif
</section>
