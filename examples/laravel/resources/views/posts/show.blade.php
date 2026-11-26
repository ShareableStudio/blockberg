@extends('layouts.app')

@section('title', $post->title)

@push('head')
    <link rel="stylesheet" href="{{ asset('vendor/blockberg/frontend.css') }}">
@endpush

@section('content')
    <div class="post">
        <h1>{{ $post->title }}</h1>
        {{ $post->content }}
    </div>
    <p><a href="{{ route('posts.edit', $post) }}">Edit</a></p>
@endsection
