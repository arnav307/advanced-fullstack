@props(['action'])

<form action="{{ $action }}" method="POST" class="inline"
      onsubmit="return confirm('Are you sure you want to delete this record?')">
    @csrf
    @method('DELETE')
    <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-md bg-red-600 text-xs font-medium text-white hover:bg-red-700 transition-colors cursor-pointer whitespace-nowrap">
        Delete
    </button>
</form>