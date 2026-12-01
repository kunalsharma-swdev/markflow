<?php

require_once __DIR__ . '/../scr/Markdownlexer.php';

$lexer = new MarkdownLexer();

$markdown = <<<MD
> First blockquote line
> Second blockquote line

This is a paragraph.

> Another blockquote

- Unordered list item 1
- Unordered list item 2
- Unordered list item 3

# A heading
## A heading 2
### A heading 3
#### Hello

- Unordered list item -1

1. Ordered list item 1
2. Ordered list item 2

--- 

***
MD;

$tokens = $lexer->tokenize($markdown);

print_r($tokens);
