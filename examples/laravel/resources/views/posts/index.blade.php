{{--
This file is part of Blockberg.

@copyright 2026 Shareable.Studio
@author    Yang <yang@shareable.studio>
@link      https://blockberg.dev
@license   MIT (see LICENSE)
--}}@extends('layouts.app')

@section('content')
    <h1>Posts</h1>
    @forelse ($posts as $post)
        <p>
            <a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a>
            (<a href="{{ route('posts.edit', $post) }}">edit</a>)
        </p>
    @empty
        <p>No posts yet. <a href="{{ route('posts.create') }}">Create one</a>.</p>
    @endforelse
@endsection
