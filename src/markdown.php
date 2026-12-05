<?php
/**
 * Безопасный рендер Markdown для теории уроков (разделы 2.3, 11.3).
 * Альтернатива Parsedown без внешних зависимостей: весь текст экранируется,
 * сырой HTML запрещён, ссылки — только http/https и внутренние пути.
 *
 * Поддерживает: ##/### заголовки, абзацы, **жирный**, *курсив*, `код`,
 * списки (- и 1.), таблицы | a | b |, цитаты >, --- , ссылки [текст](url).
 */

function md_escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/** Инлайн-разметка: сначала экранируем, потом добавляем свои теги. */
function md_inline(string $text): string
{
    $text = md_escape($text);
    // ссылки [текст](url) — только безопасные протоколы (раздел 11.3)
    $text = preg_replace_callback(
        '/\[([^\]]+)\]\(([^)\s]+)\)/u',
        function (array $m) {
            $url = $m[2];
            $safe = preg_match('~^(https?://|#|/(?!/))[^\s]*$~i', $url) === 1;
            $href = $safe ? $url : '#';
            $ext = str_starts_with($url, 'http');
            $attrs = $ext ? ' target="_blank" rel="noopener noreferrer"' : '';
            return '<a href="' . $href . '"' . $attrs . '>' . $m[1] . '</a>';
        },
        $text
    );
    $text = preg_replace('/\*\*([^*]+)\*\*/u', '<strong>$1</strong>', $text);
    $text = preg_replace('/(?<!\*)\*([^*\s][^*]*)\*(?!\*)/u', '<em>$1</em>', $text);
    $text = preg_replace('/`([^`]+)`/u', '<code>$1</code>', $text);
    return $text;
}

/** Рендер Markdown в безопасный HTML. */
function markdown_to_html(string $markdown): string
{
    $lines = preg_split('/\r\n|\r|\n/', $markdown);
    $html = [];
    $listType = null;        // 'ul' | 'ol' | null
    $inQuote = false;
    $paragraph = [];
    $tableRows = [];

    $closeList = function () use (&$listType, &$html) {
        if ($listType !== null) {
            $html[] = '</' . $listType . '>';
            $listType = null;
        }
    };
    $closeQuote = function () use (&$inQuote, &$html) {
        if ($inQuote) {
            $html[] = '</blockquote>';
            $inQuote = false;
        }
    };
    $closeParagraph = function () use (&$paragraph, &$html) {
        if ($paragraph) {
            $html[] = '<p>' . md_inline(implode(' ', $paragraph)) . '</p>';
            $paragraph = [];
        }
    };
    $closeTable = function () use (&$tableRows, &$html) {
        if ($tableRows) {
            $html[] = render_md_table($tableRows);
            $tableRows = [];
        }
    };
    $closeAll = function () use ($closeList, $closeQuote, $closeParagraph, $closeTable) {
        $closeParagraph();
        $closeList();
        $closeQuote();
        $closeTable();
    };

    foreach ($lines as $line) {
        $trimmed = trim($line);

        // Таблица: строка из | ... |
        if ($trimmed !== '' && str_starts_with($trimmed, '|') && str_ends_with($trimmed, '|')) {
            $closeParagraph();
            $closeList();
            $closeQuote();
            $cells = array_map('trim', explode('|', trim($trimmed, '|')));
            // разделитель |---|---| / |:---:|:---:| пропускаем, если КАЖДАЯ ячейка — разделитель
            $isSep = $cells && !array_filter($cells, fn($c) => !preg_match('/^:?-{2,}:?$/', $c));
            if (!$isSep) {
                $tableRows[] = $cells;
            }
            continue;
        }
        $closeTable();

        if ($trimmed === '') {
            $closeParagraph();
            $closeList();
            $closeQuote();
            continue;
        }

        // Заголовки ## / ###
        if (preg_match('/^(#{2,4})\s+(.+)$/u', $trimmed, $m)) {
            $closeAll();
            $level = min(4, strlen($m[1]) + 1); // ## → h3, ### → h4
            $html[] = '<h' . $level . '>' . md_inline($m[2]) . '</h' . $level . '>';
            continue;
        }

        // Горизонтальная линия
        if (preg_match('/^(-{3,}|\*{3,})$/', $trimmed)) {
            $closeAll();
            $html[] = '<hr>';
            continue;
        }

        // Цитата
        if (str_starts_with($trimmed, '> ')) {
            $closeParagraph();
            $closeList();
            if (!$inQuote) {
                $html[] = '<blockquote>';
                $inQuote = true;
            }
            $html[] = '<p>' . md_inline(mb_substr($trimmed, 2)) . '</p>';
            continue;
        }
        $closeQuote();

        // Маркированный список
        if (preg_match('/^[-*]\s+(.+)$/u', $trimmed, $m)) {
            $closeParagraph();
            if ($listType !== 'ul') {
                $closeList();
                $html[] = '<ul>';
                $listType = 'ul';
            }
            $html[] = '<li>' . md_inline($m[1]) . '</li>';
            continue;
        }

        // Нумерованный список
        if (preg_match('/^\d+[.)]\s+(.+)$/u', $trimmed, $m)) {
            $closeParagraph();
            if ($listType !== 'ol') {
                $closeList();
                $html[] = '<ol>';
                $listType = 'ol';
            }
            $html[] = '<li>' . md_inline($m[1]) . '</li>';
            continue;
        }

        $closeList();
        $paragraph[] = $trimmed;
    }

    $closeAll();
    return implode("\n", $html);
}

/** Сборка таблицы из накопленных строк. */
function render_md_table(array $rows): string
{
    $html = '<div class="table-wrap"><table><thead><tr>';
    $head = array_shift($rows);
    foreach ($head as $cell) {
        $html .= '<th>' . md_inline($cell) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr>';
        // выравниваем количество ячеек по шапке
        for ($i = 0; $i < count($head); $i++) {
            $html .= '<td>' . md_inline($row[$i] ?? '') . '</td>';
        }
        $html .= '</tr>';
    }
    return $html . '</tbody></table></div>';
}
