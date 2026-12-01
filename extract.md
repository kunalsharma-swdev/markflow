# MarkBase Markdown Test Document

This file is a **test fixture** for our custom Markdown parser. It contains common Markdown syntax, plus a few widely used extensions.

You can write regular paragraphs with plain text, *italic text*, **bold text**, ***bold and italic text***, and ~~strikethrough text~~.

A paragraph can also contain `inline code`, an [inline link](https://www.php.net/), and an image: ![A placeholder image](https://example.com/image.png "Optional image title").

Line breaks can be tested with two trailing spaces  
or with a blank line between paragraphs.

## 1. Headings

# Heading level 1
## Heading level 2
### Heading level 3
#### Heading level 4
##### Heading level 5
###### Heading level 6

## 2. Lists

### Unordered list

- First item
- Second item
  - Nested item A
  - Nested item B
- Third item

### Ordered list

1. Install PHP.
2. Create the project directory.
3. Run the development server.
   1. Open the browser.
   2. Check the rendered page.

### Task list (GitHub-Flavored Markdown extension)

- [x] Create the Markdown fixture
- [ ] Implement heading parsing
- [ ] Add inline formatting

## 3. Blockquotes and callouts

> This is a blockquote.
>
> It can contain multiple paragraphs.
>
> > This is a nested blockquote.

> [!NOTE]
> This is a note-style callout. Alert syntax is an extension, not part of basic CommonMark.

> [!WARNING] Be careful
> This is a warning-style callout with a title.

## 4. Code

Inline code looks like `echo "Hello, world!";`.

### Fenced code block: PHP

```php
<?php

declare(strict_types=1);

function greet(string $name): string
{
    return "Hello, {$name}!";
}

echo greet("MarkBase");
```

### Fenced code block: JavaScript

```javascript
const greet = (name) => {
    console.log(`Hello, ${name}!`);
};

greet("MarkBase");
```

### Fenced code block without a language

```
This block has no language identifier.
The renderer should still preserve whitespace and escape HTML.
```

### Indented code block

    <?php
    echo "Indented code block";

## 5. Links and references

Visit the [PHP website][php-site] for documentation.

[php-site]: https://www.php.net/ "PHP official website"

An automatic URL may look like <https://example.com/>. An email address may look like <developer@example.com>.

## 6. Tables

| Feature | Status | Priority |
|:--------|:------:|--------:|
| Headings | Planned | High |
| Paragraphs | Planned | High |
| Tables | Later | Medium |
| Syntax highlighting | Later | High |

## 7. Horizontal rules

The line below is a horizontal rule:

---

## 8. Escaping and special characters

Use a backslash to display Markdown punctuation literally:

\*not italic\*, \# not a heading, and \`not inline code\`.

HTML-sensitive characters should be handled safely: `<tag>`, `&`, and `"quoted text"`.

## 9. HTML block (security test)

The parser's policy for raw HTML must be explicit. Initially, MarkBase should escape or reject raw HTML rather than render arbitrary user HTML.

<div class="example">
  This raw HTML block is intentionally included as a parser/security test.
</div>

## 10. Footnotes (extension)

Markdown footnotes are supported by some processors, but not by basic CommonMark.

Here is a sentence with a footnote reference.[^parser]

[^parser]: A parser converts source text into a structured representation or output.

## 11. Definition list (extension)

Markdown parser
: A component that recognizes Markdown syntax and generates HTML.

Syntax highlighter
: A component that identifies tokens in source code and wraps them in HTML spans.

## 12. Final checklist

- [ ] Every block should be recognized in the correct order.
- [ ] Inline syntax should not be parsed inside code spans or fenced code blocks.
- [ ] Fenced code contents must be HTML-escaped before highlighting.
- [ ] Unknown code languages should render as escaped plain code.
- [ ] Malformed input should not crash the parser.

---

*End of MarkBase Markdown test document.*
