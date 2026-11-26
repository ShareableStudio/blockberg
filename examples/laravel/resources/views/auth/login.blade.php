@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <h1>Log in</h1>
    <p>Demo user of this local example: <code>demo@example.test</code> / <code>demo</code></p>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label for="password">Password</label>
        <input type="password" name="password" id="password" required>
        <button type="submit" class="button">Log in</button>
    </form>
@endsection
