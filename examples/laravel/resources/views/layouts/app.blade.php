<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Blockberg Laravel example')</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; color: #1e1e1e; background: #f6f7f7; }
        nav { display: flex; gap: 1rem; align-items: center; padding: .75rem 1.5rem; background: #1e1e1e; }
        nav a, nav button { color: #fff; background: none; border: 0; font: inherit; cursor: pointer; text-decoration: none; }
        nav form { margin-left: auto; }
        main { max-width: 960px; margin: 1.5rem auto; padding: 0 1rem; }
        label { display: block; font-weight: 600; margin: 1rem 0 .25rem; }
        input[type=text], input[type=email], input[type=password] { width: 100%; box-sizing: border-box; padding: .5rem; }
        .button { display: inline-block; margin-top: 1rem; padding: .5rem 1rem; color: #fff; background: #3858e9; border: 0; border-radius: 2px; font: inherit; cursor: pointer; text-decoration: none; }
        .error { color: #b32d2e; }
        .post { background: #fff; padding: 1rem 1.5rem; }
    </style>
    @stack('head')
</head>
<body>
    <nav>
        <a href="{{ route('posts.index') }}">Posts</a>
        <a href="{{ route('posts.create') }}">New post</a>
        @auth
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Log out ({{ auth()->user()->email }})</button>
            </form>
        @endauth
    </nav>
    <main>
        @yield('content')
    </main>
</body>
</html>
