@extends('layouts.guest')

@section('description', 'Mission, vision and values of Cavite State University and its Business and Resource Generation Unit.')

@section('content')
    <x-header :title="last($breadcrumbs)['label']" :breadcrumbs="$breadcrumbs" />

    <main class="container page-section about">
        <section>
            <h2 class="section-title">University Mission & Vision</h2>
            <div class="about__row" data-reveal>
                <img src="{{ asset('images/campus-960.webp') }}" alt="The main campus of Cavite State University from above"
                    width="960" height="640" loading="lazy" decoding="async">
                <div class="wg-box">
                    <h3>Vision</h3>
                    <p>The Premier University in historic Cavite globally recognized for excellence in character development,
                        academics, research, innovation and sustainable community engagement.</p>
                    <h3>Mission</h3>
                    <p>Cavite State University shall provide excellent, equitable, and relevant educational opportunities in the
                        arts, sciences and technology through quality instruction and responsive research and development
                        activities.</p>
                    <p>It shall produce professional, skilled and morally upright individuals for global competitiveness.</p>
                </div>
            </div>
        </section>

        <section>
            <h2 class="section-title">BaRG Mission & Vision</h2>
            <div class="about__row about__row--reverse" data-reveal>
                <div class="about__pictures">
                    <img src="{{ asset('images/OVPEBA.jpg') }}" alt="Staff of the unit in front of a university banner"
                        width="1428" height="818" loading="lazy" decoding="async">
                    <img src="{{ asset('images/ovp.jpg') }}" alt="Staff of the unit at a campus event" width="2048" height="1210"
                        loading="lazy" decoding="async">
                </div>
                <div class="wg-box">
                    <h3>BaRG Vision</h3>
                    <p>The office of Production and Resource Generation of Cavite State University as an aggressive arm of the
                        University in resource generation and an entrepreneurship model of SUCs in this country.</p>
                    <h3>BaRG Mission</h3>
                    <p>To vigorously pursue a sustainable resource generation program using the University's resources while
                        developing the capabilities of its staff, faculty, students and other partners.</p>
                </div>
            </div>
        </section>

        <section>
            <h2 class="section-title">Quality Policy & Core Values</h2>
            <div class="about__row" data-reveal>
                <div class="wg-box">
                    <h3>Quality Policy</h3>
                    <p>We commit to the highest standards of education. Value our stakeholder. Strive for continual improvement of
                        our products and services, and Uphold the University's tenets of Truth, Excellence, and Service to produce
                        globally competitive and morally upright individuals.</p>
                </div>
                <div class="wg-box">
                    <h3>Core Values</h3>
                    <ul class="about__values">
                        <li>Truth</li>
                        <li>Excellence</li>
                        <li>Service</li>
                    </ul>
                </div>
            </div>
        </section>
    </main>
@endsection

@push('styles')
    @vite('resources/css/pages/shared/about.css')
@endpush
