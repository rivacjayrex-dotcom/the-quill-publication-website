@extends('layouts.publication')

@section('title', 'Newsroom login')

@section('content')
<section class="login-panel">
    <div class="login-card">
        <h1><b>Welcome!</b></h1>
        @include('staff.partials.login-form', ['idPrefix' => 'page-'])
    </div>
</section>
@endsection
