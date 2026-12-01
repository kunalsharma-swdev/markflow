<?php

require_once __DIR__ . '/InlineParser.php';

class MarkdownParser
{
    //
    //     public function parse(string $markdown): array
    //     {
    //         # code...
    //         $lines = explode("\n", $markdown);
    //         $ast = [];
    //         foreach ($lines as $index => $line) {
    //             # code...
    //
    //
    //             echo "Line $index: $line\n";
    //
    //             /* Approach-1: Crappy
    //             if (str_starts_with($line, "######")) {
    //                 echo "This is a Heading-6";
    //             } else if (str_starts_with($line, "#####")) {
    //                 echo "This is a Heading-5";
    //             } else if (str_starts_with($line, "####")) {
    //                 echo "This is a Heading-4";
    //             } else if (str_starts_with($line, "###")) {
    //                 echo "This is a Heading-3";
    //             } else if (str_starts_with($line, "##")) {
    //                 echo "This is a Heading-2";
    //             } else if (str_starts_with($line, "#")) {
    //                 echo "This is a Heading-1";
    //             }
    //         */
    //
    //             //TODO: Match headings
    //             if (preg_match('/^(#{1,6})\s+(.+)$/', $line, $matches)) {
    //                 // Extract heading information
    //                 /*
    //                 * line = ### hello world 
    //                 *   $matches[0]	### Hello World	Entire match
    //                     $matches[1]	###	Heading markers
    //                     $matches[2]	Hello World	Heading text
    //                 */
    //                 $lcl = [
    //                     "type" => "heading",
    //                     "level" => strlen($matches[1]),
    //                     "content" => $matches[2]
    //                 ];
    //
    //                 array_push($ast, $lcl);
    //             }
    //
    //             //TODO : Match Fenced code blocks 
    //             /*
    //             * ```language_name  
    //             * Some text in here 
    //             * ```
    //             *
    //             * ^```(\w+)? 
    //             * ^ start of the line 
    //             * ``` match this 
    //             * () capture group 
    //             * \w+ word(s) 
    //             * ? optional 
    //             *
    //             *
    //             */
    //             if (preg_match('^```(\w+)?', $line, $matches)) {
    //                 $insideCodeBlock = false;
    //                 $codeLanguage = 'text';
    //
    //             }
    //         }
    //         return [];
    //     }
    // }
    //

    private InlineParser $inlineParser;

    public function __construct()
    {
        $this->inlineParser = new InlineParser();
    }

    private function flushCurrentList(&$ast, &$currentListType, &$currentListItems)
    {
        if ($currentListType !== null) {
            $ast[] = [
                'type' => $currentListType,
                'items' => $currentListItems
            ];
            $currentListItems = [];
            $currentListType = null;
        }
    }

    public function parse(array $tokens): array
    {
        $ast = [];

        // this will be used to track the current list type and items
        $currentListType = null;
        $currentListItems = [];

        foreach ($tokens as $token) {

            // hanel the list 
            if ($token['type'] === 'UNORDERED_LIST' || $token['type'] === 'ORDERED_LIST') {
                $newListType = ($token['type'] === 'UNORDERED_LIST') ? 'unordered_list' : 'ordered_list';

                if ($currentListType === null) {
                    $currentListType = $newListType;
                }

                // mismatch and not null tells us a new kind of list is there 
                if ($currentListType !== null && $currentListType !== $newListType) {

                    $ast[] = [
                        'type' => $currentListType,
                        'items' => $currentListItems
                    ];

                    $currentListItems = [];
                    $currentListType = $newListType;
                }

                $currentListItems[] = [
                    'type' => 'list_item',
                    // 'content' => $token['matches'][2]
                    "children" => $this->inlineParser->parse($token['matches'][2])
                ];

                continue;
            }

            // if not a list then flush and rest 
            $this->flushCurrentList($ast, $currentListType, $currentListItems);

            switch ($token['type']) {

                // Heading
                case 'HEADING':
                    $ast[] = [
                        'type' => 'heading',
                        'level' => strlen($token['matches'][1]),
                        // 'content' => $token['matches'][2]
                        "children" => $this->inlineParser->parse($token['matches'][2])
                    ];
                    break;

                // Paragraph
                case 'PARAGRAPH':
                    $ast[] = [
                        'type' => 'paragraph',
                        // 'content' => $token['content']
                        "children" => $this->inlineParser->parse($token['content'])
                    ];
                    break;

                // Fenced code block
                case 'CODE_BLOCK':
                    $ast[] = [
                        'type' => 'code_block',
                        'language' => $token['language'],
                        'content' => $token['content']
                    ];
                    break;

                // Blockquote
                case 'BLOCKQUOTE':
                    $ast[] = [
                        'type' => 'blockquote',
                        // 'content' => $token['content']
                        "children" => $this->inlineParser->parse($token['content'])
                    ];
                    break;

                // Unordered list item
                case 'UNORDERED_LIST':
                    $ast[] = [
                        'type' => 'unordered_list_item',
                        'marker' => $token['matches'][1],
                        // 'content' => $token['matches'][2]
                        "children" => $this->inlineParser->parse($token['matches'][2])
                    ];
                    break;

                // Ordered list item
                case 'ORDERED_LIST':
                    $ast[] = [
                        'type' => 'ordered_list_item',
                        'marker' => $token['matches'][1],
                        // 'content' => $token['matches'][2]
                        "children" => $this->inlineParser->parse($token['matches'][2])
                    ];
                    break;

                // Horizontal rule
                case 'HORIZONTAL_RULE':
                    $ast[] = [
                        'type' => 'horizontal_rule'
                    ];
                    break;

                // Blank lines do not need AST nodes
                case 'BLANK_LINE':
                    break;
            }
        }


        // flush any remaining list items at the end of parsing
        $this->flushCurrentList($ast, $currentListType, $currentListItems);

        return $ast;
    }
}
