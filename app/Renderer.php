<?php

# includes 
require_once __DIR__ . '/../scr/Markdownlexer.php';
require_once __DIR__ . '/../scr/MarkdownParser.php';
require_once __DIR__ . '/../scr/HTMLGenerator.php';

class Renderer
{
    private MarkdownLexer $lexer;
    private MarkdownParser $parser;
    private HTMLGenerator $generator;

    # cunstructor 
    public function __construct()
    {
        $this->lexer = new MarkdownLexer();
        $this->parser = new MarkdownParser();
        $this->generator = new HTMLGenerator();
    }

    public function render(string $markdown): string
    {
        // Step 1: Markdown to tokens
        $tokens = $this->lexer->tokenize($markdown);

        // Step 2: Tokens to AST
        $ast = $this->parser->parse($tokens);

        // Step 3: AST to HTML
        return $this->generator->generate($ast);
    }
}
