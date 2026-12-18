<x-layouts.app title="Students">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Students</h1>
            <p class="mt-1 text-sm text-gray-500">Browse, search, and manage registered students.</p>
        </div>
        <a href="{{ route('students.create') }}"
           class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 transition-colors whitespace-nowrap">
            Add Student
        </a>
    </div>

    <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-gray-200">
            <label for="student-search" class="block text-sm font-medium text-gray-700 mb-1">Search Students</label>
            <input
                type="search"
                id="student-search"
                placeholder="Search students..."
                class="block w-full md:max-w-sm rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
            >
            <p id="student-search-error" class="mt-2 text-sm text-red-600" hidden></p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left border-collapse">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">ID</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Email</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Phone</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody id="student-table-body" class="divide-y divide-gray-200 bg-white">
                    {{-- Students will be loaded using Fetch API --}}
                </tbody>
            </table>
        </div>

        <div id="student-pagination" class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-200 bg-gray-50 px-4 py-3">
            <button type="button" id="student-previous"
                    class="w-full sm:w-auto inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer transition-colors"
                    disabled>
                Previous
            </button>
            <span id="student-page" class="text-sm font-medium text-gray-700">
                Page 1
            </span>
            <button type="button" id="student-next"
                    class="w-full sm:w-auto inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer transition-colors">
                Next
            </button>
        </div>
    </div>

    <script>
        const studentSearchInput = document.querySelector('#student-search');
        const studentTableBody = document.querySelector('#student-table-body');
        const studentSearchError = document.querySelector('#student-search-error');
        const previousButton = document.querySelector('#student-previous');
        const nextButton = document.querySelector('#student-next');
        const pageLabel = document.querySelector('#student-page');
        const studentDataUrl = @json(route('students.data'));

        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;
        let studentSearchTimeout = null;

        function escapeStudentHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function renderStudents(data) {
            if (!data.students || data.students.length === 0) {
                return `
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">No students found.</td>
                    </tr>
                `;
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
            let studentTableRows = '';

            data.students.forEach(student => {
                const id = Number(student.id);
                studentTableRows += `
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">${id}</td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">${escapeStudentHtml(student.name)}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">${escapeStudentHtml(student.email)}</td>
                        <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">${escapeStudentHtml(student.phone)}</td>
                        <td class="px-4 py-3 text-sm whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <a href="/students/${id}"
                                   class="inline-flex items-center px-3 py-1.5 rounded-md border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                                    View
                                </a>
                                <a href="/students/${id}/edit"
                                   class="inline-flex items-center px-3 py-1.5 rounded-md border border-blue-200 bg-blue-50 text-xs font-medium text-blue-700 hover:bg-blue-100 transition-colors">
                                    Edit
                                </a>
                                <form action="/students/${id}" method="POST" class="inline"
                                      onsubmit="return confirm('Are you sure you want to delete this record?')">
                                    <input type="hidden" name="_token" value="${escapeStudentHtml(csrfToken)}" autocomplete="off">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-md bg-red-600 text-xs font-medium text-white hover:bg-red-700 transition-colors cursor-pointer whitespace-nowrap">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                `;
            });

            return studentTableRows;
        }

        function updateStudentPagination(currentPage, lastPage) {
            previousButton.disabled = currentPage <= 1;
            nextButton.disabled = currentPage >= lastPage;
            pageLabel.textContent = `Page ${currentPage}`;
        }

        async function loadStudents(page = 1) {
            if (studentController) {
                studentController.abort();
            }
            studentController = new AbortController();

            studentSearchError.hidden = true;
            studentSearchError.textContent = '';

            const search = studentSearchInput.value.trim();
            const params = new URLSearchParams({ page: String(page) });
            if (search !== '') {
                params.set('search', search);
            }

            try {
                const response = await fetch(`${studentDataUrl}?${params.toString()}`, {
                    signal: studentController.signal,
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}`);
                }

                const data = await response.json();

                studentTableBody.innerHTML = renderStudents(data);
                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;
                updateStudentPagination(currentStudentPage, lastStudentPage);
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                studentSearchError.textContent = 'Unable to load students. Please try again.';
                studentSearchError.hidden = false;
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            loadStudents(1);
        });

        nextButton.addEventListener('click', function () {
            if (currentStudentPage < lastStudentPage) {
                loadStudents(currentStudentPage + 1);
            }
        });

        previousButton.addEventListener('click', function () {
            if (currentStudentPage > 1) {
                loadStudents(currentStudentPage - 1);
            }
        });

        studentSearchInput.addEventListener('input', function () {
            clearTimeout(studentSearchTimeout);
            studentSearchTimeout = setTimeout(() => {
                loadStudents(1);
            }, 300);
        });
    </script>
</x-layouts.app>