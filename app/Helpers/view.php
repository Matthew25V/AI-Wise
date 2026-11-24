<?php

declare(strict_types=1);

if (!function_exists('render_partial')) {
    /**
     * Render a PHP view template into a string without a layout wrapper.
     */
    function render_partial(string $template, array $data = []): string
    {
        $viewFile = BASE_PATH . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $template) . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("View not found: $template");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        return (string) ob_get_clean();
    }
}

if (!function_exists('view')) {
    /**
     * Render a view inside an optional layout template and clear old form input.
     */
    function view(string $template, array $data = [], ?string $layout = 'dashboard'): void
    {
        $data['currentUser'] = $data['currentUser'] ?? current_user();
        $data['flashes'] = $data['flashes'] ?? get_flashes();
        $content = render_partial($template, $data);

        if ($layout !== null) {
            $data['content'] = $content;
            echo render_partial('layouts/' . $layout, $data);
        } else {
            echo $content;
        }

        clear_old();
    }
}

if (!function_exists('abort_error')) {
    /**
     * Send an HTTP status code and render the unified error page.
     */
    function abort_error(int $code, string $message = ''): never
    {
        http_response_code($code);
        $defaultMessages = [
            403 => 'Access denied. You do not have permission to view or perform this action.',
            404 => 'The page or record you requested could not be found.',
            405 => 'This request method is not allowed for the requested endpoint.',
            429 => 'Too many requests detected. Please wait before trying again.',
            500 => 'An unexpected internal error occurred. Please try again later.',
        ];
        $title = match ($code) {
            403 => '403 Forbidden',
            404 => '404 Not Found',
            405 => '405 Method Not Allowed',
            429 => '429 Too Many Requests',
            default => $code . ' Error',
        };
        $msg = $message !== '' ? $message : ($defaultMessages[$code] ?? 'An error occurred.');

        $errorView = BASE_PATH . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'errors' . DIRECTORY_SEPARATOR . 'error.php';
        if (is_file($errorView)) {
            view('errors/error', [
                'pageTitle' => $title,
                'statusCode' => $code,
                'errorTitle' => $title,
                'errorMessage' => $msg,
            ], 'public');
        } else {
            echo '<h1>' . e($title) . '</h1><p>' . e($msg) . '</p>';
        }
        exit;
    }
}

if (!function_exists('format_inline_edu')) {
    /**
     * Format inline bold (**...**) and code (`...`) after HTML escaping.
     */
    function format_inline_edu(string $rawText): string
    {
        $escaped = e($rawText);
        $escaped = preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped) ?? $escaped;
        $escaped = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $escaped) ?? $escaped;
        $escaped = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $escaped) ?? $escaped;
        return $escaped;
    }
}

if (!function_exists('format_educational_text')) {
    /**
     * Safely render structured educational text (headings, lists, callouts, tables, paragraphs) without raw HTML injection.
     */
    function format_educational_text(?string $text): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
        if ($text === '') {
            return '';
        }

        $blocks = preg_split("/\n{2,}/", $text) ?: [];
        $html = [];

        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }
            $lines = explode("\n", $block);

            // Heading block (### or ####)
            if (count($lines) === 1 && preg_match('/^(#{3,4})\s+(.+)$/', $lines[0], $m)) {
                $tag = strlen($m[1]) === 3 ? 'h4' : 'h5';
                $html[] = '<' . $tag . ' class="edu-subheading">' . format_inline_edu($m[2]) . '</' . $tag . '>';
                continue;
            }

            // Markdown pipe table block
            if (count($lines) >= 2 && str_starts_with(trim($lines[0]), '|')) {
                $tableHtml = ['<div class="table-wrap"><table class="edu-table">'];
                $rowIndex = 0;
                foreach ($lines as $line) {
                    $trimmedLine = trim($line);
                    if (!str_starts_with($trimmedLine, '|')) {
                        continue;
                    }
                    $cells = array_map('trim', explode('|', trim($trimmedLine, '|')));
                    $isSeparator = true;
                    foreach ($cells as $c) {
                        if (!preg_match('/^:?-{2,}:?$/', $c)) {
                            $isSeparator = false;
                            break;
                        }
                    }
                    if ($isSeparator) {
                        continue;
                    }
                    if ($rowIndex === 0) {
                        $tableHtml[] = '<thead><tr>';
                        foreach ($cells as $cell) {
                            $tableHtml[] = '<th>' . format_inline_edu($cell) . '</th>';
                        }
                        $tableHtml[] = '</tr></thead><tbody>';
                    } else {
                        $tableHtml[] = '<tr>';
                        foreach ($cells as $cell) {
                            $tableHtml[] = '<td>' . format_inline_edu($cell) . '</td>';
                        }
                        $tableHtml[] = '</tr>';
                    }
                    $rowIndex++;
                }
                $tableHtml[] = '</tbody></table></div>';
                $html[] = implode('', $tableHtml);
                continue;
            }

            // Callout block (> ...)
            $allQuotes = true;
            foreach ($lines as $line) {
                if (!str_starts_with(ltrim($line), '>')) {
                    $allQuotes = false;
                    break;
                }
            }
            if ($allQuotes) {
                $inner = array_map(static function (string $l): string {
                    return format_inline_edu(ltrim(substr(ltrim($l), 1)));
                }, $lines);
                $html[] = '<div class="edu-callout">' . implode('<br>', $inner) . '</div>';
                continue;
            }

            // Unordered list
            $allBullets = true;
            foreach ($lines as $line) {
                if (!preg_match('/^\s*[-*]\s+/', $line)) {
                    $allBullets = false;
                    break;
                }
            }
            if ($allBullets) {
                $items = array_map(static function (string $l): string {
                    return '<li>' . format_inline_edu(preg_replace('/^\s*[-*]\s+/', '', $l) ?? $l) . '</li>';
                }, $lines);
                $html[] = '<ul class="edu-list">' . implode('', $items) . '</ul>';
                continue;
            }

            // Ordered list
            $allOrdered = true;
            foreach ($lines as $line) {
                if (!preg_match('/^\s*\d+\.\s+/', $line)) {
                    $allOrdered = false;
                    break;
                }
            }
            if ($allOrdered) {
                $items = array_map(static function (string $l): string {
                    return '<li>' . format_inline_edu(preg_replace('/^\s*\d+\.\s+/', '', $l) ?? $l) . '</li>';
                }, $lines);
                $html[] = '<ol class="edu-list">' . implode('', $items) . '</ol>';
                continue;
            }

            // Mixed block or heading followed by paragraph/list
            $firstLine = $lines[0];
            if (preg_match('/^(#{3,4})\s+(.+)$/', $firstLine, $m)) {
                $tag = strlen($m[1]) === 3 ? 'h4' : 'h5';
                $rest = implode("\n", array_slice($lines, 1));
                $html[] = '<' . $tag . ' class="edu-subheading">' . format_inline_edu($m[2]) . '</' . $tag . '>'
                    . format_educational_text($rest);
                continue;
            }

            $formattedLines = array_map('format_inline_edu', $lines);
            $html[] = '<p>' . implode('<br>', $formattedLines) . '</p>';
        }

        return implode("\n", $html);
    }
}

if (!function_exists('aiwise_icon')) {
    /**
     * Return a crisp local inline Lucide-style outline SVG icon matching navigation, feature, or status keys.
     */
    function aiwise_icon(string $key, string $class = 'icon-svg'): string
    {
        $paths = [
            'layout-dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
            'book-open' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
            'library' => '<path d="m16 6 4 14"/><path d="M12 6v14"/><path d="M8 8v12"/><path d="M4 4v16"/>',
            'file-text' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
            'clipboard-check' => '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
            'pencil-line' => '<path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/>',
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'graduation-cap' => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>',
            'megaphone' => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
            'file-bar-chart' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 18v-1"/><path d="M12 18v-6"/><path d="M16 18v-3"/>',
            'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5V19A9 3 0 0 0 21 19V5"/><path d="M3 12A9 3 0 0 0 21 12"/>',
            'settings' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
            'user-round' => '<circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/>',
            'key-round' => '<path d="M2 18v3c0 .6.4 1 1 1h4v-3h3v-3h2l1.4-1.4a6.5 6.5 0 1 0-4-4Z"/><circle cx="16.5" cy="7.5" r=".5" fill="currentColor"/>',
            'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
            'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
            'log-out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
            'panel-left-close' => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m16 15-3-3 3-3"/>',
            'panel-left-open' => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m14 9 3 3-3 3"/>',
            'menu' => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
            'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
            'type' => '<polyline points="4 7 4 4 20 4 20 7"/><line x1="9" x2="15" y1="20" y2="20"/><line x1="12" x2="12" y1="4" y2="20"/>',
            'check-circle' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
            'alert-triangle' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
            'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
            'x-circle' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
            'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
            'lock' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
            'unlock' => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/>',
            'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
            'arrow-left' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
            'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
            'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
            'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
            'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
            'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
            'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
            'sparkles' => '<path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>',
            'layers' => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
            'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
            'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
            'rotate-ccw' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
            'copy' => '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
            'cpu' => '<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/>',
            'message-square' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/>',
            'search-check' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="m8.5 11 1.7 1.7 3.5-3.5"/>',
            'shield-check' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
            'compass' => '<circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
            'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        ];
        $inner = $paths[$key] ?? $paths['book'];
        return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
    }
}

if (!function_exists('status_badge_html')) {
    /**
     * Render a status badge paired with a semantic Lucide icon so status is never conveyed by color alone.
     */
    function status_badge_html(string $status, ?string $customLabel = null): string
    {
        $map = [
            'completed' => ['Completed', 'badge-success', 'check-circle'],
            'approved' => ['Approved', 'badge-success', 'check-circle'],
            'passed' => ['Passed', 'badge-success', 'check-circle'],
            'active' => ['Active', 'badge-success', 'check-circle'],
            'in_progress' => ['In Progress', 'badge-blue', 'clock'],
            'submitted' => ['Submitted', 'badge-info', 'clock'],
            'under_review' => ['Under Review', 'badge-info', 'eye'],
            'available' => ['Available', 'badge-orange', 'unlock'],
            'revision_requested' => ['Revision Requested', 'badge-warning', 'alert-triangle'],
            'pending' => ['Pending', 'badge-warning', 'clock'],
            'failed' => ['Not Passed', 'badge-danger', 'x-circle'],
            'inactive' => ['Inactive', 'badge-danger', 'x-circle'],
            'locked' => ['Locked', 'badge-muted', 'lock'],
            'draft' => ['Draft', 'badge-muted', 'pencil-line'],
            'not_started' => ['Not Started', 'badge-muted', 'clock'],
        ];
        $meta = $map[$status] ?? [ucfirst(str_replace('_', ' ', $status)), 'badge-muted', 'info'];
        $label = $customLabel ?? $meta[0];
        return '<span class="badge ' . e($meta[1]) . '">'
            . aiwise_icon($meta[2], 'icon-svg icon-xs')
            . '<span>' . e($label) . '</span>'
            . '</span>';
    }
}
