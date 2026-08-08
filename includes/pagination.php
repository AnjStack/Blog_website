<?php
/**
 * BlogSphere CMS - Bootstrap 5 Pagination Generator
 */

function render_pagination(int $total_items, int $per_page, int $current_page, string $base_link): string {
    $total_pages = ceil($total_items / $per_page);
    if ($total_pages <= 1) return '';

    // Append parameter separator
    $connector = strpos($base_link, '?') !== false ? '&' : '?';

    $html = '<nav aria-label="Page navigation" class="my-4">';
    $html .= '<ul class="pagination justify-content-center custom-pagination gap-1">';

    // Previous Link
    if ($current_page > 1) {
        $prev_url = $base_link . $connector . 'page=' . ($current_page - 1);
        $html .= '<li class="page-item"><a class="page-link rounded-circle shadow-sm" href="' . $prev_url . '" aria-label="Previous"><i class="fas fa-chevron-left"></i></a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link rounded-circle opacity-50"><i class="fas fa-chevron-left"></i></span></li>';
    }

    // Page Numbers
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link rounded-circle shadow-sm" href="' . $base_link . $connector . 'page=1">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link rounded-circle border-0">...</span></li>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $current_page ? 'active fw-bold' : '';
        $page_url = $base_link . $connector . 'page=' . $i;
        $html .= '<li class="page-item ' . $active . '"><a class="page-link rounded-circle shadow-sm" href="' . $page_url . '">' . $i . '</a></li>';
    }

    if ($end < $total_pages) {
        if ($end < $total_pages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link rounded-circle border-0">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link rounded-circle shadow-sm" href="' . $base_link . $connector . 'page=' . $total_pages . '">' . $total_pages . '</a></li>';
    }

    // Next Link
    if ($current_page < $total_pages) {
        $next_url = $base_link . $connector . 'page=' . ($current_page + 1);
        $html .= '<li class="page-item"><a class="page-link rounded-circle shadow-sm" href="' . $next_url . '" aria-label="Next"><i class="fas fa-chevron-right"></i></a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link rounded-circle opacity-50"><i class="fas fa-chevron-right"></i></span></li>';
    }

    $html .= '</ul>';
    $html .= '</nav>';

    return $html;
}
