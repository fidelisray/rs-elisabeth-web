{{-- Navigasi halaman daftar konten. Dipakai lewat $paginator->links('components.pagination'). --}}
@if ($paginator->hasPages())
    <nav class="content-pagination" aria-label="{{ __('Navigasi halaman') }}">
        <ul class="content-pagination-list">
            @if (! $paginator->onFirstPage())
                <li>
                    <a class="content-pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('Halaman sebelumnya') }}">
                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                    </a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="content-pagination-gap" aria-hidden="true">{{ $element }}</li>
                @else
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page === $paginator->currentPage())
                                <span class="content-pagination-link is-current" aria-current="page" aria-label="{{ __('Halaman :page', ['page' => $page]) }}">{{ $page }}</span>
                            @else
                                <a class="content-pagination-link" href="{{ $url }}" aria-label="{{ __('Halaman :page', ['page' => $page]) }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li>
                    <a class="content-pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('Halaman berikutnya') }}">
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </a>
                </li>
            @endif
        </ul>
    </nav>
@endif
