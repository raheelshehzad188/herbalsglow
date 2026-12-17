@extends($layout)
@section('content')
<section class="section hc-page">
    <div class="container">
        <h1 class="section__title">Contact</h1>
        <form class="hc-form" style="margin-top:24px" action="{{ url('/contact_us') }}" method="POST">
            @csrf
            <input type="text" name="name" placeholder="Your name" required>
            <input type="email" name="email" placeholder="Your email" required>
            <input type="text" name="subject" placeholder="Subject">
            <textarea name="message" rows="5" placeholder="Message" required></textarea>
            <button class="btn btn--primary" type="submit">Send</button>
        </form>
    </div>
</section>
@endsection
