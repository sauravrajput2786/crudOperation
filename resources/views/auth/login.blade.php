 <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center">

<div class="w-full max-w-md bg-white rounded-2xl shadow-lg overflow-hidden">

    {{-- Header --}}
    <div class="bg-indigo-600 px-8 py-8 text-center">
        <h1 class="text-white text-2xl font-bold">Welcome Back</h1>
        <p class="text-indigo-200 text-sm mt-1">Sign in to your account</p>
    </div>

    {{-- Flash messages --}}
    <div class="px-8 pt-6">
        @if(session('success'))
            <div class="p-3 bg-green-50 border border-green-200 rounded-lg text-green-700 text-sm mb-4">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm mb-4">
                {{ session('error') }}
            </div>
        @endif
    </div>

    {{-- Form --}}
    <form method="POST" action="{{ route('login.post') }}" class="px-8 pb-8 space-y-5">
        @csrf

        {{-- Email --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm
                          focus:outline-none focus:ring-2 focus:ring-indigo-400
                          @error('email') border-red-400 @enderror">
            @error('email')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password --}}
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
            <input type="password" name="password" required
                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm
                          focus:outline-none focus:ring-2 focus:ring-indigo-400">
            @error('password')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Remember me --}}
        <div class="flex items-center gap-2">
            <input type="checkbox" name="remember" id="remember"
                   class="w-4 h-4 text-indigo-600 rounded border-gray-300">
            <label for="remember" class="text-sm text-gray-600">Remember me</label>
        </div>

        {{-- Submit --}}
        <button type="submit"
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white
                       font-semibold py-2.5 rounded-lg text-sm transition-colors">
            Sign In
        </button>

    </form>
</div>

</body>
</html>