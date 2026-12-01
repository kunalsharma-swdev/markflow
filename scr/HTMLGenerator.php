<?php

class HTMLGenerator
{
    public function generate(array $ast): string
    {
        $html = '';
        // now just traverse 
        foreach ($ast as $node) {
            switch ($node['type']) {
                // Headings
                case 'heading':
                    $level = (int) $node['level'];

                    if ($level < 1 || $level > 6) {
                        throw new InvalidArgumentException(
                            "Invalid heading level: {$level}"
                        );
                    }

                    $html .= "<h{$level}>";
                    $html .= $this->renderInline($node['children']);
                    $html .= "</h{$level}>\n";

                    break;


                // Paragraphs
                case 'paragraph':

                    $html .= '<p>';
                    $html .= $this->renderInline($node['children']);
                    $html .= "</p>\n";

                    break;


                // Blockquotes
                case 'blockquote':

                    $content = isset($node['children'])
                        ? $this->renderInline($node['children'])
                        : $this->escape($node['content'] ?? '');

                    $html .= "<blockquote>\n";
                    $html .= "<p>{$content}</p>\n";
                    $html .= "</blockquote>\n";

                    break;


                // Unordered lists
                case 'unordered_list':

                    $html .= "<ul>\n";

                    foreach ($node['items'] as $item) {
                        $content = isset($item['children'])
                            ? $this->renderInline($item['children'])
                            : $this->escape($item['content'] ?? '');
                        $html .= "<li>{$content}</li>\n";
                    }
                    $html .= "</ul>\n";
                    break;

                // Ordered lists
                case 'ordered_list':
                    $html .= "<ol>\n";
                    foreach ($node['items'] as $item) {
                        $content = isset($item['children'])
                            ? $this->renderInline($item['children'])
                            : $this->escape($item['content'] ?? '');
                        $html .= "<li>{$content}</li>\n";
                    }
                    $html .= "</ol>\n";
                    break;

                // Horizontal rule
                case 'horizontal_rule':
                    $html .= "<hr>\n";
                    break;

                // Fenced code blocks
                case 'code_block':
                    $language = $node['language'] ?? '';
                    $html .= '<pre><code';

                    if ($language !== '') {
                        $html .= ' class="language-';
                        $html .= $this->escape($language);
                        $html .= '"';
                    }

                    $html .= '>';
                    // Code must remain literal, not inline-parsed.
                    $html .= $this->escape($node['content']);
                    $html .= "</code></pre>\n";
                    break;


                default:

                    throw new UnexpectedValueException(
                        "Unsupported AST node: " . $node['type']
                    );
            }
        }

        return $html;
    }


    /*
     * Render inline AST nodes.
     */
    private function renderInline(array $nodes): string
    {
        $html = '';
        foreach ($nodes as $node) {
            switch ($node['type']) {
                // Ordinary text
                case 'text':
                    $html .= $this->escape($node['content']);
                    break;


                // Bold
                case 'strong_emphasis':
                    $html .= '<strong>';
                    $html .= $this->renderInline($node['children']);
                    $html .= '</strong>';
                    break;


                // Italic
                case 'emphasis':
                    $html .= '<em>';
                    $html .= $this->renderInline($node['children']);
                    $html .= '</em>';
                    break;


                // Strikethrough
                case 'strikethrough':
                    $html .= '<del>';
                    $html .= $this->renderInline($node['children']);
                    $html .= '</del>';
                    break;


                // Inline code
                case 'code_span':
                    $html .= '<code>';
                    $html .= $this->escape($node['content']);
                    $html .= '</code>';
                    break;


                // Hyperlinks
                case 'link':

                    $url = $this->sanitizeUrl(
                        $node['url'],
                        true
                    );

                    $html .= '<a href="';
                    $html .= $this->escape($url);
                    $html .= '"';

                    if (isset($node['title'])) {
                        $html .= ' title="';
                        $html .= $this->escape($node['title']);
                        $html .= '"';
                    }

                    $html .= '>';
                    $html .= $this->renderInline($node['children']);
                    $html .= '</a>';
                    break;


                // Images
                case 'image':

                    $url = $this->sanitizeUrl(
                        $node['src'],
                        false
                    );
                    $html .= '<img src="';
                    $html .= $this->escape($url);
                    $html .= '" alt="';
                    $html .= $this->escape($node['alt']);
                    $html .= '"';
                    if (isset($node['title'])) {
                        $html .= ' title="';
                        $html .= $this->escape($node['title']);
                        $html .= '"';
                    }
                    $html .= '>';
                    // fix: image fall throught the default case
                    break; 


                default:
                    throw new UnexpectedValueException(
                        "Unsupported inline AST node: " . $node['type']
                    );
            }
        }

        return $html;
    }


    /*
     * Escape HTML special characters.
     */
    private function escape(string $value): string
    {
        return htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }


    /*
     * allow safe URL schemes.
     * Relative URLs and fragments are also supported.
     */
    private function sanitizeUrl(
        string $url,
        bool $allowMailto = false
    ): string {

        $url = trim($url);

        // Reject empty URLs and control characters.
        if (
            $url === '' ||
            preg_match('/[\x00-\x20\x7F]/', $url)
        ) {
            return '';
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        if ($scheme !== null) {

            $allowedSchemes = $allowMailto
                ? ['http', 'https', 'mailto']
                : ['http', 'https'];

            if (
                !in_array(
                    strtolower($scheme),
                    $allowedSchemes,
                    true
                )
            ) {
                return '';
            }
        }

        return $url;
    }
}
