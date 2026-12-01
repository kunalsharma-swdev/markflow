<?php

require_once __DIR__ . '/../scr/HTMLGenerator.php';

$generator = new HTMLGenerator();

$ast = [
    [
        'type' => 'heading',
        'level' => 1,
        'children' => [
            ['type' => 'text', 'content' => 'Hello World']
        ]
    ],
    [
        'type' => 'paragraph',
        'children' => [
            ['type' => 'text', 'content' => 'Welcome to MarkBase.']
        ]
    ]
];

$expected = "<h1>Hello World</h1>\n<p>Welcome to MarkBase.</p>\n";

$actual = $generator->generate($ast);

if ($actual === $expected) {
    echo "PASS: Heading and paragraph generation!\n";
} else {
    echo "FAIL!\n";
    echo "Expected:\n";
    echo $expected;
    echo "\nActual:\n";
    echo $actual;
    exit(1);
}
