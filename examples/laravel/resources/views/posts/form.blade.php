@extends('layouts.app')

@section('title', $post->exists ? 'Edit post' : 'New post')

@section('content')
    <h1>{{ $post->exists ? 'Edit post' : 'New post' }}</h1>
    <form method="POST" action="{{ $post->exists ? route('posts.update', $post) : route('posts.store') }}">
        @csrf
        @if ($post->exists)
            @method('PUT')
        @endif
        <label for="title">Title</label>
        <input type="text" name="title" id="title" value="{{ old('title', $post->title) }}" required>
        @error('title')<p class="error">{{ $message }}</p>@enderror
        <label for="content">Content</label>
        <x-blockberg::editor name="content" id="content" :value="old('content', $post->content ?? '')" />
        @error('content')<p class="error">{{ $message }}</p>@enderror
        <button type="submit" class="button">Save</button>
    </form>
@endsection
