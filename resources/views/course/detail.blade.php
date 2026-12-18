<x-layouts.app title="Course Details">
    <div class="w-full max-w-3xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Course Details</h1>
            <p class="mt-1 text-sm text-gray-500">Overview of the selected course information.</p>
        </div>

        <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-6 sm:p-8">
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <dt class="text-sm font-medium text-gray-500">ID</dt>
                    <dd class="mt-1 text-base font-semibold text-gray-900">{{ $course->id }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Name</dt>
                    <dd class="mt-1 text-base font-semibold text-gray-900">{{ $course->name }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Duration</dt>
                    <dd class="mt-1 text-base font-semibold text-gray-900">{{ $course->duration }} weeks</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Fee</dt>
                    <dd class="mt-1 text-base font-semibold text-gray-900">{{ number_format($course->fee, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Difficulty</dt>
                    <dd class="mt-1 text-base font-semibold text-gray-900">{{ $course->difficulty }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Active</dt>
                    <dd class="mt-1">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $course->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                            {{ $course->is_active ? 'Yes' : 'No' }}
                        </span>
                    </dd>
                </div>
                <div class="md:col-span-2">
                    <dt class="text-sm font-medium text-gray-500">Description</dt>
                    <dd class="mt-1 text-sm text-gray-900 leading-relaxed">{{ $course->description ?: 'No description provided.' }}</dd>
                </div>
            </dl>

            <div class="flex flex-col sm:flex-row sm:items-center gap-3 mt-6 pt-6 border-t border-gray-200">
                <a href="{{ route('courses.edit', $course) }}"
                   class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 transition-colors">
                    Edit Course
                </a>
                <a href="{{ route('courses.index') }}"
                   class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                    Back to Courses
                </a>
            </div>
        </div>
    </div>
</x-layouts.app>