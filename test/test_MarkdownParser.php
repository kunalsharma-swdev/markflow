<?php

require_once __DIR__ . '/../scr/Markdownlexer.php';
require_once __DIR__ . '/../scr/MarkdownParser.php';
require_once __DIR__ . '/../scr/InlineParser.php';

$lexer = new MarkdownLexer();
$parser = new MarkdownParser();

$tests = [

    // 1. Heading with inline formatting
    'Heading with bold' => [
        'markdown' => '# Learn **PHP**',
        'expected' => [
            [
                'type' => 'heading',
                'level' => 1,
                'children' => [
                    ['type' => 'text', 'content' => 'Learn '],
                    [
                        'type' => 'strong_emphasis',
                        'children' => [
                            ['type' => 'text', 'content' => 'PHP']
                        ]
                    ]
                ]
            ]
        ]
    ],

    // 2. Multiple heading levels
    'Multiple headings' => [
        'markdown' => "# Database Systems\n### SQL",
        'expected' => [
            [
                'type' => 'heading',
                'level' => 1,
                'children' => [
                    ['type' => 'text', 'content' => 'Database Systems']
                ]
            ],
            [
                'type' => 'heading',
                'level' => 3,
                'children' => [
                    ['type' => 'text', 'content' => 'SQL']
                ]
            ]
        ]
    ],

    // 3. Paragraph with all inline features
    'Complete inline formatting' => [
        'markdown' => 'This is **bold**, *italic*, ~~deleted~~, `code`, [OpenAI](https://openai.com), and ![logo](logo.png).',
        'expected' => [
            [
                'type' => 'paragraph',
                'children' => [
                    ['type' => 'text', 'content' => 'This is '],

                    [
                        'type' => 'strong_emphasis',
                        'children' => [
                            ['type' => 'text', 'content' => 'bold']
                        ]
                    ],

                    ['type' => 'text', 'content' => ', '],

                    [
                        'type' => 'emphasis',
                        'children' => [
                            ['type' => 'text', 'content' => 'italic']
                        ]
                    ],

                    ['type' => 'text', 'content' => ', '],

                    [
                        'type' => 'strikethrough',
                        'children' => [
                            ['type' => 'text', 'content' => 'deleted']
                        ]
                    ],

                    ['type' => 'text', 'content' => ', '],

                    [
                        'type' => 'code_span',
                        'content' => 'code'
                    ],

                    ['type' => 'text', 'content' => ', '],

                    [
                        'type' => 'link',
                        'url' => 'https://openai.com',
                        'children' => [
                            ['type' => 'text', 'content' => 'OpenAI']
                        ]
                    ],

                    ['type' => 'text', 'content' => ', and '],

                    [
                        'type' => 'image',
                        'alt' => 'logo',
                        'src' => 'logo.png'
                    ],

                    ['type' => 'text', 'content' => '.']
                ]
            ]
        ]
    ],

    // 4. Blockquote with inline formatting
    'Blockquote with bold' => [
        'markdown' => '> Read **carefully**.',
        'expected' => [
            [
                'type' => 'blockquote',
                'children' => [
                    ['type' => 'text', 'content' => 'Read '],
                    [
                        'type' => 'strong_emphasis',
                        'children' => [
                            ['type' => 'text', 'content' => 'carefully']
                        ]
                    ],
                    ['type' => 'text', 'content' => '.']
                ]
            ]
        ]
    ],

    // 5. Unordered list with inline formatting
    'Unordered list' => [
        'markdown' => "- Learn *PHP*\n- Build **MarkBase**",
        'expected' => [
            [
                'type' => 'unordered_list',
                'items' => [
                    [
                        'type' => 'list_item',
                        'children' => [
                            ['type' => 'text', 'content' => 'Learn '],
                            [
                                'type' => 'emphasis',
                                'children' => [
                                    ['type' => 'text', 'content' => 'PHP']
                                ]
                            ]
                        ]
                    ],
                    [
                        'type' => 'list_item',
                        'children' => [
                            ['type' => 'text', 'content' => 'Build '],
                            [
                                'type' => 'strong_emphasis',
                                'children' => [
                                    ['type' => 'text', 'content' => 'MarkBase']
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ]
    ],

    // 6. Ordered list with inline formatting
    'Ordered list' => [
        'markdown' => "1. First **step**\n2. Second *step*",
        'expected' => [
            [
                'type' => 'ordered_list',
                'items' => [
                    [
                        'type' => 'list_item',
                        'children' => [
                            ['type' => 'text', 'content' => 'First '],
                            [
                                'type' => 'strong_emphasis',
                                'children' => [
                                    ['type' => 'text', 'content' => 'step']
                                ]
                            ]
                        ]
                    ],
                    [
                        'type' => 'list_item',
                        'children' => [
                            ['type' => 'text', 'content' => 'Second '],
                            [
                                'type' => 'emphasis',
                                'children' => [
                                    ['type' => 'text', 'content' => 'step']
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ]
    ],

    // 7. Horizontal rule
    'Horizontal rule' => [
        'markdown' => '---',
        'expected' => [
            [
                'type' => 'horizontal_rule'
            ]
        ]
    ],

    // 8. Fenced code block
    'Fenced code block' => [
        'markdown' => "```php\necho \"Hello World\";\n```",
        'expected' => [
            [
                'type' => 'code_block',
                'language' => 'php',
                'content' => 'echo "Hello World";'
            ]
        ]
    ],

    // 9. Code block must preserve inline-looking syntax
    'Code block preserves Markdown' => [
        'markdown' => "```php\necho \"**bold**\";\n```",
        'expected' => [
            [
                'type' => 'code_block',
                'language' => 'php',
                'content' => 'echo "**bold**";'
            ]
        ]
    ],

    // 10. Mixed document
    'Complete Markdown document' => [
        'markdown' => <<<'MD'
# MarkBase

A Markdown **parser** written in PHP.

> Learning *Markdown* step by step.

- Lexer
- Parser
- **HTML Generator**

1. Write code
2. Test code

---

```php
echo "Hello MarkBase!";
```
MD,
        'expected' => [
            [
                'type' => 'heading',
                'level' => 1,
                'children' => [
                    ['type' => 'text', 'content' => 'MarkBase']
                ]
            ],
            [
                'type' => 'paragraph',
                'children' => [
                    ['type' => 'text', 'content' => 'A Markdown '],
                    [
                        'type' => 'strong_emphasis',
                        'children' => [
                            ['type' => 'text', 'content' => 'parser']
                        ]
                    ],
                    ['type' => 'text', 'content' => ' written in PHP.']
                ]
            ],
            [
                'type' => 'blockquote',
                'children' => [
                    ['type' => 'text', 'content' => 'Learning '],
                    [
                        'type' => 'emphasis',
                        'children' => [
                            ['type' => 'text', 'content' => 'Markdown']
                        ]
                    ],
                    ['type' => 'text', 'content' => ' step by step.']
                ]
            ],
            [
                'type' => 'unordered_list',
                'items' => [
                    [
                        'type' => 'list_item',
                        'children' => [
                            ['type' => 'text', 'content' => 'Lexer']
                        ]
                    ],
                    [
                        'type' => 'list_item',
                        'children' => [
                            ['type' => 'text', 'content' => 'Parser']
                        ]
                    ],
                    [
                        'type' => 'list_item',
                        'children' => [
                            [
                                'type' => 'strong_emphasis',
                                'children' => [
                                    ['type' => 'text', 'content' => 'HTML Generator']
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            [
                'type' => 'ordered_list',
                'items' => [
                    [
                        'type' => 'list_item',
                        'children' => [
                            ['type' => 'text', 'content' => 'Write code']
                        ]
                    ],
                    [
                        'type' => 'list_item',
                        'children' => [
                            ['type' => 'text', 'content' => 'Test code']
                        ]
                    ]
                ]
            ],
            [
                'type' => 'horizontal_rule'
            ],
            [
                'type' => 'code_block',
                'language' => 'php',
                'content' => 'echo "Hello MarkBase!";'
            ]
        ]
    ],
];

// Test runner
$passed = 0;
$failed = 0;

foreach ($tests as $name => $test) {

    $tokens = $lexer->tokenize($test['markdown']);
    $actual = $parser->parse($tokens);

    if ($actual === $test['expected']) {
        echo "[PASS] $name\n";
        $passed++;
    } else {
        echo "[FAIL] $name\n";

        echo "\nMarkdown input:\n";
        echo $test['markdown'] . "\n";

        echo "\nExpected AST:\n";
        print_r($test['expected']);

        echo "\nActual AST:\n";
        print_r($actual);

        echo "\n----------------------------------------\n";

        $failed++;
    }
}

// Final summary
echo "\n========================================\n";
echo "MarkBase Parser Test Summary\n";
echo "========================================\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total:  " . count($tests) . "\n";

if ($failed > 0) {
    exit(1);
}

echo "\nAll parser tests passed!\n";
