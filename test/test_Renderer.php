<?php

require_once __DIR__ . '/../app/Renderer.php';

$renderer = new Renderer();

$markdown = <<<'MD'
# MarkBase

This is a **Markdown renderer** built with PHP.

- Lexer
- Parser
- HTML Generator
MD;

$actual = $renderer->render($markdown);

$expected = <<<'HTML'
<h1>MarkBase</h1>
<p>This is a <strong>Markdown renderer</strong> built with PHP.</p>
<ul>
<li>Lexer</li>
<li>Parser</li>
<li>HTML Generator</li>
</ul>
HTML;

$expected .= "\n";

if ($actual === $expected) {
    echo "PASS: Renderer integration works!\n";
} else {
    echo "FAIL: Renderer integration failed.\n";

    echo "\nExpected:\n";
    echo $expected;

    echo "\nActual:\n";
    echo $actual;

    exit(1);
}
