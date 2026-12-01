
<?php

require_once __DIR__ . '/../scr/InlineParser.php';

$parser = new InlineParser();

$tests = [

    // 1. Ordinary text
    'Ordinary text' => [
        'input' => 'This is ordinary text.',
        'expected' => [
            [
                'type' => 'text',
                'content' => 'This is ordinary text.'
            ]
        ]
    ],

    // 2. Empty input
    'Empty input' => [
        'input' => '',
        'expected' => []
    ],

    // 3. Bold using **
    'Bold formatting' => [
        'input' => 'This is **bold** text.',
        'expected' => [
            ['type' => 'text', 'content' => 'This is '],
            [
                'type' => 'strong_emphasis',
                'children' => [
                    ['type' => 'text', 'content' => 'bold']
                ]
            ],
            ['type' => 'text', 'content' => ' text.']
        ]
    ],

    // 4. Bold using __
    'Bold underscore' => [
        'input' => 'This is __bold__ text.',
        'expected' => [
            ['type' => 'text', 'content' => 'This is '],
            [
                'type' => 'strong_emphasis',
                'children' => [
                    ['type' => 'text', 'content' => 'bold']
                ]
            ],
            ['type' => 'text', 'content' => ' text.']
        ]
    ],

    // 5. Multiple bold sections
    'Multiple bold sections' => [
        'input' => 'Hello **world**, this is **MarkBase**!',
        'expected' => [
            ['type' => 'text', 'content' => 'Hello '],
            [
                'type' => 'strong_emphasis',
                'children' => [
                    ['type' => 'text', 'content' => 'world']
                ]
            ],
            ['type' => 'text', 'content' => ', this is '],
            [
                'type' => 'strong_emphasis',
                'children' => [
                    ['type' => 'text', 'content' => 'MarkBase']
                ]
            ],
            ['type' => 'text', 'content' => '!']
        ]
    ],

    // 6. Italic using *
    'Italic formatting' => [
        'input' => 'This is *italic* text.',
        'expected' => [
            ['type' => 'text', 'content' => 'This is '],
            [
                'type' => 'emphasis',
                'children' => [
                    ['type' => 'text', 'content' => 'italic']
                ]
            ],
            ['type' => 'text', 'content' => ' text.']
        ]
    ],

    // 7. Italic using _
    'Italic underscore' => [
        'input' => 'This is _italic_ text.',
        'expected' => [
            ['type' => 'text', 'content' => 'This is '],
            [
                'type' => 'emphasis',
                'children' => [
                    ['type' => 'text', 'content' => 'italic']
                ]
            ],
            ['type' => 'text', 'content' => ' text.']
        ]
    ],

    // 8. Strikethrough
    'Strikethrough' => [
        'input' => 'This is ~~deleted~~ text.',
        'expected' => [
            ['type' => 'text', 'content' => 'This is '],
            [
                'type' => 'strikethrough',
                'children' => [
                    ['type' => 'text', 'content' => 'deleted']
                ]
            ],
            ['type' => 'text', 'content' => ' text.']
        ]
    ],

    // 9. Inline code
    'Inline code' => [
        'input' => 'Run `echo "Hello";` here.',
        'expected' => [
            ['type' => 'text', 'content' => 'Run '],
            [
                'type' => 'code_span',
                'content' => 'echo "Hello";'
            ],
            ['type' => 'text', 'content' => ' here.']
        ]
    ],

    // 10. Link
    'Link' => [
        'input' => 'Visit [OpenAI](https://openai.com).',
        'expected' => [
            ['type' => 'text', 'content' => 'Visit '],
            [
                'type' => 'link',
                'url' => 'https://openai.com',
                'children' => [
                    ['type' => 'text', 'content' => 'OpenAI']
                ]
            ],
            ['type' => 'text', 'content' => '.']
        ]
    ],

    // 11. Link with title
    'Link with title' => [
        'input' => 'Visit [OpenAI](https://openai.com "Website").',
        'expected' => [
            ['type' => 'text', 'content' => 'Visit '],
            [
                'type' => 'link',
                'url' => 'https://openai.com',
                'children' => [
                    ['type' => 'text', 'content' => 'OpenAI']
                ],
                'title' => 'Website'
            ],
            ['type' => 'text', 'content' => '.']
        ]
    ],

    // 12. Image
    'Image' => [
        'input' => 'Look at ![Cat](cat.png).',
        'expected' => [
            ['type' => 'text', 'content' => 'Look at '],
            [
                'type' => 'image',
                'alt' => 'Cat',
                'src' => 'cat.png'
            ],
            ['type' => 'text', 'content' => '.']
        ]
    ],

    // 13. Image with title
    'Image with title' => [
        'input' => 'Look at ![Cat](cat.png "A cute cat").',
        'expected' => [
            ['type' => 'text', 'content' => 'Look at '],
            [
                'type' => 'image',
                'alt' => 'Cat',
                'src' => 'cat.png',
                'title' => 'A cute cat'
            ],
            ['type' => 'text', 'content' => '.']
        ]
    ],

    // 14. Combined formatting
    'Combined formatting' => [
        'input' => 'This is **bold**, *italic*, ~~deleted~~ and `code`.',
        'expected' => [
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
            ['type' => 'text', 'content' => ' and '],
            [
                'type' => 'code_span',
                'content' => 'code'
            ],
            ['type' => 'text', 'content' => '.']
        ]
    ],

    // 15. Nested formatting
    'Nested formatting' => [
        'input' => '**Bold and *italic* inside**',
        'expected' => [
            [
                'type' => 'strong_emphasis',
                'children' => [
                    ['type' => 'text', 'content' => 'Bold and '],
                    [
                        'type' => 'emphasis',
                        'children' => [
                            ['type' => 'text', 'content' => 'italic']
                        ]
                    ],
                    ['type' => 'text', 'content' => ' inside']
                ]
            ]
        ]
    ],
];

// Test runner
$passed = 0;
$failed = 0;

foreach ($tests as $name => $test) {

    $actual = $parser->parse($test['input']);

    if ($actual === $test['expected']) {
        echo "[PASS] $name\n";
        $passed++;
    } else {
        echo "[FAIL] $name\n";

        echo "\nInput:\n";
        print_r($test['input']);

        echo "\nExpected:\n";
        print_r($test['expected']);

        echo "\nActual:\n";
        print_r($actual);

        echo "\n-----------------------------\n";

        $failed++;
    }
}

// Final summary
echo "\n=============================\n";
echo "InlineParser Test Summary\n";
echo "=============================\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total:  " . count($tests) . "\n";

if ($failed > 0) {
    exit(1);
}

echo "\nAll tests passed!\n";
