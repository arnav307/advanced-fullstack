<x-layouts.app title="Courses">
    <h1>Courses</h1>
    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>

    <div class="form-group" style="margin-top: 16px;">
        <label for="course-search">Search Courses</label>
        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
        >
    </div>

    <p id="course-search-error" class="error" hidden></p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="course-results">
            @forelse ($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const courseSearchError = document.querySelector('#course-search-error');
        const courseSearchUrl = @json(route('courses.search'));

        let courseSearchTimeout = null;
        let courseAbortController = null;

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function buildTableRow(course) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
            const id = Number(course.id);

            return `
                <tr>
                    <td>${id}</td>
                    <td>${escapeHtml(course.name)}</td>
                    <td>${Number(course.duration)} weeks</td>
                    <td>${Number(course.fee).toFixed(2)}</td>
                    <td>${escapeHtml(course.difficulty)}</td>
                    <td>${course.is_active ? 'Yes' : 'No'}</td>
                    <td>
                        <a href="/courses/${id}">View</a>
                        <a href="/courses/${id}/edit">Edit</a>
                        <form action="/courses/${id}" method="POST" class="inline-form"
                              onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }

        async function searchCourses(search) {
            if (courseAbortController) {
                courseAbortController.abort();
            }
            courseAbortController = new AbortController();

            courseSearchError.hidden = true;
            courseSearchError.textContent = '';

            const params = new URLSearchParams({ search });

            try {
                const response = await fetch(`${courseSearchUrl}?${params.toString()}`, {
                    signal: courseAbortController.signal,
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}`);
                }

                const courses = await response.json();

                if (courses.length === 0) {
                    courseResults.innerHTML = '<tr><td colspan="7">No courses found.</td></tr>';
                    return;
                }

                courseResults.innerHTML = courses.map(buildTableRow).join('');
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                courseSearchError.textContent = 'Unable to load courses. Please try again.';
                courseSearchError.hidden = false;
            }
        }

        searchInput.addEventListener('input', function () {
            clearTimeout(courseSearchTimeout);
            const value = this.value;
            courseSearchTimeout = setTimeout(() => {
                searchCourses(value);
            }, 300);
        });
    </script>
</x-layouts.app>