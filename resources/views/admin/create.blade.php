 
  <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Student</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">

<nav class="bg-indigo-700 shadow">
    <div class="max-w-4xl mx-auto px-4 h-16 flex items-center justify-between">
        <a href="{{ route('admin.dashboard') }}"
           class="text-indigo-200 hover:text-white text-sm">
            ← Back to Dashboard
        </a>
        <span class="text-white font-bold">Admin Panel</span>
    </div>
</nav>

<main class="max-w-2xl mx-auto px-4 py-10">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">Create New Student</h1>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
        <form method="POST" action="{{ route('admin.store') }}"
              enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                {{-- Name --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2.5
                                  text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400
                                  @error('name') border-red-400 @enderror">
                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Email --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Email <span class="text-red-500">*</span>
                    </label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2.5
                                  text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400
                                  @error('email') border-red-400 @enderror">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Course --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Course <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="course" value="{{ old('course') }}" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2.5
                                  text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                </div>

                {{-- Password --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Password <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="password" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2.5
                                  text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400
                                  @error('password') border-red-400 @enderror">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Confirm Password --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Confirm Password <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="password_confirmation" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2.5
                                  text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                </div>

                {{-- Role --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Role <span class="text-red-500">*</span>
                    </label>
                    <select name="role" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2.5
                                   text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                        <option value="user"  @selected(old('role','user')==='user')>User</option>
                        <option value="admin" @selected(old('role')==='admin')>Admin</option>
                    </select>
                </div>

                {{-- Status --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select name="status" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2.5
                                   text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                        <option value="active"   @selected(old('status','active')==='active')>Active</option>
                        <option value="inactive" @selected(old('status')==='inactive')>Inactive</option>
                    </select>
                </div>

                {{-- Image --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Image
                    </label>
                    <input type="file" name="image" accept="image/*"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2
                                  text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                </div>

            </div>

            <div class="flex items-center justify-between pt-4 border-t border-gray-100">
                <a href="{{ route('admin.dashboard') }}"
                   class="text-sm text-gray-500 px-5 py-2.5 border border-gray-200
                          rounded-lg hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white
                               font-semibold text-sm px-6 py-2.5 rounded-lg">
                    Create Student
                </button>
            </div>

        </form>
    </div>
</main>
</body>
</html>