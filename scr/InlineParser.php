<?php

class InlineParser
{

    /**** 
     * for bold text we need ast like following  
     *
     * Hello **World I'm medhansh** text."
     * 
     * hello -> text node
     * World I'm medhansh -> strong_emphasis node
     * text. -> text node
     */
    private array $rules = [

        // Images: ![alt](url)
        'image' => [
            'pattern' => '~!\[([^\]]*)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)~',
        ],

        // Links: [text](url)
        'link' => [
            'pattern' => '~\[([^\]]+)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)~',
        ],

        // Inline code: `code`
        'code_span' => [
            'pattern' => '~(?<!`)`([^`]+)`(?!`)~',
        ],

        // Strikethrough: ~~text~~
        'strikethrough' => [
            'pattern' => '#(?<!~)~~(.+?)~~(?!~)#',
        ],

        // Bold: **text**
        /*** 
         * (\*\*|__) capture group for both ** and __ 
         *  (.+?) capture group for the text inside the bold markers
         * \1 backreference to the first capture group to ensure matching closing markers
         */

        'strong_emphasis_star' => [
            'pattern' => '~(?<!\*)\*\*(.+?)\*\*(?!\*)~',
        ],

        // Bold: __text__
        'strong_emphasis_underscore' => [
            'pattern' => '~(?<!_)__(.+?)__(?!_)~',
        ],

        // Italic: *text*
        'emphasis_star' => [
            'pattern' => '~(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)~',
        ],

        // Italic: _text_
        'emphasis_underscore' => [
            'pattern' => '~(?<!_)_(?!_)(.+?)(?<!_)_(?!_)~',
        ],
    ];

    private function parsePattern(
        string $text,
        string $pattern,
        string $nodeType
    ): array {

        $nodes = [];

        // Find all matches
        $matchCount = preg_match_all(
            $pattern,
            $text,
            $matches,
            PREG_OFFSET_CAPTURE
        );

        // Handle the case where no match is found
        if ($matchCount === 0) {
            return $text !== '' ? [
                [
                    'type' => 'text',
                    'content' => $text
                ]
            ] : [];
        }

        // Track the position of the previous match
        $lastPosition = 0;

        foreach ($matches[0] as $index => $match) {

            // Get the complete match
            $fullMatch = $match[0];

            // Get its starting position
            $startPosition = $match[1];

            // Extract text before the current match
            $beforeText = substr(
                $text,
                $lastPosition,
                $startPosition - $lastPosition
            );

            // Add preceding text node
            if ($beforeText !== '') {
                $nodes[] = [
                    'type' => 'text',
                    'content' => $beforeText
                ];
            }

            // Extract the formatted content
            $formattedContent = $matches['content'][$index][0];

            // Create the formatting node
            $nodes[] = [
                'type' => $nodeType,
                'children' => [
                    [
                        'type' => 'text',
                        'content' => $formattedContent
                    ]
                ]
            ];

            // Move the position past the current match
            $lastPosition = $startPosition + strlen($fullMatch);
        }

        // Extract remaining text after the final match
        $remainingText = substr($text, $lastPosition);

        if ($remainingText !== '') {
            $nodes[] = [
                'type' => 'text',
                'content' => $remainingText
            ];
        }

        return $nodes;
    }

    public function parse(string $text): array
    {
        return $this->parseInline($text);
    }

    private function parseInline(string $text): array
    {
        $nodes = [];

        $offset = 0;
        $textLength = strlen($text);

        while ($offset < $textLength) {

            $nextRuleName = null;
            $nextMatch = null;

            // Find the next inline pattern, whichever appears first.
            foreach ($this->rules as $ruleName => $rule) {

                $matchResult = preg_match(
                    $rule['pattern'],
                    $text,
                    $matches,
                    PREG_OFFSET_CAPTURE,
                    $offset
                );

                if ($matchResult === false) {
                    throw new RuntimeException(
                        "Invalid regex for inline rule: {$ruleName}"
                    );
                }

                if ($matchResult === 1) {

                    $matchStart = $matches[0][1];

                    if (
                        $nextMatch === null ||
                        $matchStart < $nextMatch[0][1]
                    ) {
                        $nextRuleName = $ruleName;
                        $nextMatch = $matches;
                    }
                }
            }

            // No more inline formatting was found.
            if ($nextMatch === null) {

                $remainingText = substr($text, $offset);

                if ($remainingText !== '') {
                    $nodes[] = [
                        'type' => 'text',
                        'content' => $remainingText
                    ];
                }

                break;
            }

            // Get match information.
            $fullMatch = $nextMatch[0][0];
            $matchStart = $nextMatch[0][1];
            $matchEnd = $matchStart + strlen($fullMatch);

            // Extract ordinary text before the current match.
            $beforeText = substr(
                $text,
                $offset,
                $matchStart - $offset
            );

            if ($beforeText !== '') {
                $nodes[] = [
                    'type' => 'text',
                    'content' => $beforeText
                ];
            }

            // Build the AST node.
            switch ($nextRuleName) {

                case 'image':

                    $imageNode = [
                        'type' => 'image',
                        'alt' => $nextMatch[1][0],
                        'src' => $nextMatch[2][0]
                    ];

                    if (
                        isset($nextMatch[3]) &&
                        $nextMatch[3][1] !== -1
                    ) {
                        $imageNode['title'] = $nextMatch[3][0];
                    }

                    $nodes[] = $imageNode;
                    break;


                case 'link':

                    $linkNode = [
                        'type' => 'link',
                        'url' => $nextMatch[2][0],
                        'children' => $this->parseInline(
                            $nextMatch[1][0]
                        )
                    ];

                    if (
                        isset($nextMatch[3]) &&
                        $nextMatch[3][1] !== -1
                    ) {
                        $linkNode['title'] = $nextMatch[3][0];
                    }

                    $nodes[] = $linkNode;
                    break;


                case 'code_span':

                    $nodes[] = [
                        'type' => 'code_span',
                        'content' => $nextMatch[1][0]
                    ];

                    break;


                case 'strikethrough':

                    $nodes[] = [
                        'type' => 'strikethrough',
                        'children' => $this->parseInline(
                            $nextMatch[1][0]
                        )
                    ];

                    break;


                case 'strong_emphasis_star':
                case 'strong_emphasis_underscore':

                    $nodes[] = [
                        'type' => 'strong_emphasis',
                        'children' => $this->parseInline(
                            $nextMatch[1][0]
                        )
                    ];

                    break;


                case 'emphasis_star':
                case 'emphasis_underscore':

                    $nodes[] = [
                        'type' => 'emphasis',
                        'children' => $this->parseInline(
                            $nextMatch[1][0]
                        )
                    ];

                    break;
            }

            // Move past the current match.
            $offset = $matchEnd;
        }

        return $nodes;
    }
}
