<?php

require_once __DIR__ . '/../scr/Markdownlexer.php';
require_once __DIR__ . '/../scr/InlineParser.php';
require_once __DIR__ . '/../scr/MarkdownParser.php';
require_once __DIR__ . '/../scr/HTMLGenerator.php';

$lexer = new MarkdownLexer();
$parser = new MarkdownParser();
$generator = new HTMLGenerator();


// Complete Markdown document
$markdown = <<<'MD'
# MarkBase

This is a **Markdown renderer** with *italic*, ~~removed~~, `inline code`, [OpenAI](https://openai.com "OpenAI website"), and ![logo](https://example.com/logo.png "Project logo").

> Read **carefully**.

- Lexer
- Parser
- **HTML Generator**

1. Write code
2. Test code

---

```php
echo "<MarkBase>";
```
MD;


// Run the complete pipeline
$tokens = $lexer->tokenize($markdown);
$ast = $parser->parse($tokens);
$html = $generator->generate($ast);


// Expected HTML
$expectedHtml = <<<'HTML'
<h1>MarkBase</h1>
<p>This is a <strong>Markdown renderer</strong> with <em>italic</em>, <del>removed</del>, <code>inline code</code>, <a href="https://openai.com" title="OpenAI website">OpenAI</a>, and <img src="https://example.com/logo.png" alt="logo" title="Project logo">.</p>
<blockquote>
<p>Read <strong>carefully</strong>.</p>
</blockquote>
<ul>
<li>Lexer</li>
<li>Parser</li>
<li><strong>HTML Generator</strong></li>
</ul>
<ol>
<li>Write code</li>
<li>Test code</li>
</ol>
<hr>
<pre><code class="language-php">echo &quot;&lt;MarkBase&gt;&quot;;</code></pre>
HTML;

$expectedHtml .= "\n";


// Test 1: Complete Markdown rendering
$passed = 0;
$failed = 0;

echo "=== END-TO-END TESTS ===\n\n";

if ($html === $expectedHtml) {
    echo "[PASS] Complete Markdown rendering\n";
    $passed++;
} else {
    echo "[FAIL] Complete Markdown rendering\n";

    echo "\nExpected HTML:\n";
    echo $expectedHtml;

    echo "\nActual HTML:\n";
    echo $html;

    $failed++;
}


// Test 2: HTML escaping
$securityMarkdown = 'Text with <script>alert("x")</script> and 5 < 10.';

$securityHtml = $generator->generate(
    $parser->parse(
        $lexer->tokenize($securityMarkdown)
    )
);

$expectedSecurityHtml =
    "<p>Text with &lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; and 5 &lt; 10.</p>\n";

if ($securityHtml === $expectedSecurityHtml) {
    echo "[PASS] HTML special character escaping\n";
    $passed++;
} else {
    echo "[FAIL] HTML special character escaping\n";
    echo "\nExpected:\n$expectedSecurityHtml";
    echo "\nActual:\n$securityHtml";
    $failed++;
}


// Test 3: Empty document
$emptyHtml = $generator->generate([]);

if ($emptyHtml === '') {
    echo "[PASS] Empty document\n";
    $passed++;
} else {
    echo "[FAIL] Empty document\n";
    $failed++;
}



// Final summary
echo "\n================================\n";
echo "MarkBase End-to-End Test Summary\n";
echo "================================\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "Total:  " . ($passed + $failed) . "\n";

if ($failed > 0) {
    exit(1);
}

echo "\nAll tests passed!\n";
