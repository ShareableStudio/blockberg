{{--
This file is part of Blockberg.

@copyright 2026 Shareable.Studio
@author    Yang <yang@shareable.studio>
@link      https://blockberg.dev
@license   MIT (see LICENSE)
--}}@extends('layouts.app')

@section('title', $post->exists ? 'Edit post' : 'New post')

@section('body-class', 'builder')

{{-- The page builder fills the window: a top bar, then the editor with its own scrolling canvas and sidebar. --}}
@push('head')
    <style>
        .builder nav { display: none; }
        .builder main { max-width: none; margin: 0; padding: 0; }
        .builder form { display: flex; flex-direction: column; height: 100vh; height: 100dvh; background: #fff; }
        .builder__bar { display: flex; align-items: center; gap: 1rem; padding: .5rem 1rem; }
        .builder__bar a { color: #1e1e1e; text-decoration: none; }
        .builder__bar input[type=text] { flex: 1; min-width: 0; font: inherit; font-weight: 600; }
        .builder__bar .button { margin-top: 0; }
        .builder .error { margin: 0; padding: 0 1rem .5rem; }
        .builder .blockberg { flex: 1; min-height: 0; display: flex; flex-direction: column; border-width: 1px 0 0; }
        .builder .blockberg__body { flex: 1; min-height: 0; }
        .builder .blockberg__canvas { min-height: 0; overflow: auto; }
    </style>
@endpush

@section('content')
    <form method="POST" action="{{ $post->exists ? route('posts.update', $post) : route('posts.store') }}">
        @csrf
        @if ($post->exists)
            @method('PUT')
        @endif
        <div class="builder__bar">
            <a href="{{ route('posts.index') }}">← Posts</a>
            <input type="text" name="title" id="title" aria-label="Title" placeholder="Title" value="{{ old('title', $post->title) }}" required>
            <button type="submit" class="button">Save</button>
        </div>
        @error('title')<p class="error">{{ $message }}</p>@enderror
        @error('content')<p class="error">{{ $message }}</p>@enderror
        <x-blockberg::editor name="content" id="content" aria-label="Content" :value="old('content', $post->content ?? '')" />
    </form>
@endsection
