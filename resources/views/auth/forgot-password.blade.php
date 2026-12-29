<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset your password — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="h-full flex items-center justify-center py-12 px-4">
    <div class="w-full max-w-sm bg-white rounded-xl border border-gray-200 shadow-sm p-8">
        <h1 class="text-lg font-semibold text-gray-900 mb-4">Reset your password</h1>
        @if(session('status'))<p class="mb-4 text-sm text-green-700">{{ session('status') }}</p>@endif
        @if($errors->any())<p class="mb-4 text-sm text-red-600">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <input type="email" name="email" required placeholder="Work email" class="border border-gray-300 rounded-md px-3 py-2 text-sm w-full">
            <button type="submit" class="w-full py-2.5 bg-blue-700 text-white text-sm font-medium rounded-lg hover:bg-blue-800">Send reset link</button>
        </form>
        <a href="{{ route('login') }}" class="mt-4 block text-center text-sm text-blue-700 hover:underline">Back to sign in</a>
    </div>
</body>
</html>
