<?php

class MarkdownLexer
{
    /* 
            * TODO: heading
            * '/^(#{1,6})\s+(.+)$/' 
            *
            * ^ start of liem 
            * (#{1,6}) capture group 
            * \s+ tab space or multiple whitespaces 
            * (.) capture group, for Universal - \n 
            * $ end of line 
            *
            * TODO: code blocks
            * ^```(\w+)? 
            *
            * ^ start of the line 
            * ``` match this 
            * () capture group 
            * \w+ word(s) 
            * ? optional 
            *
            * TODO: blank lines 
            *'/^\s*$/' 
            *
            * ^	Start of line
            * \s*	Zero or more whitespace characters
            * $	End of line
            *
            *
            */


    private array $rules = [
        'HEADING' => '/^(#{1,6})\s+(.+)$/',
        'FENCE'   => '/^```(\w+)?\s*$/',
        'BLANK_LINE' => '/^\s*$/',
        'BLOCKQUOTE' => '/^>\s?(.*)$/',
        'UNORDERED_LIST' => '/^\s*([-*+])\s+(.+)$/',
        'ORDERED_LIST' => '/^\s*(\d+[.)])\s+(.+)$/',
        'HORIZONTAL_RULE' => '/^\s*(?:(?:-\s*){3,}|(?:\*\s*){3,}|(?:_\s*){3,})$/',
    ];

    private function flushParagraph(array &$tokens, array &$paragraphContent): void
    {
        // Implement this

        if (!empty($paragraphContent)) {
            $token = array(
                'type' => 'PARAGRAPH',
                'content' => implode("\n", $paragraphContent)
            );
            array_push($tokens, $token);
            $paragraphContent = [];
        }
        return;
    }

    private function flushBlockquote(array &$tokens, array &$blockquoteContent): void
    {
        // Your implementation here

        if (!empty($blockquoteContent)) {
            $token = array(
                'type' => 'BLOCKQUOTE',
                'content' => implode("\n", $blockquoteContent)
            );
            array_push($tokens, $token);
            $blockquoteContent = [];
        }
        return;
    }

    public function tokenize(string $markdown): array
    {
        $lines = explode("\n", $markdown);
        $tokens = [];

        // later to be used for the fencing thing
        $insideCodeBlock = false;
        $codeLanguage = 'text';
        $codeContent = [];

        // later to be used for the paragraph 
        $paragraphContent = [];
        /*** 
         * When to flush a paragraph 
         *  Blank line
         * Heading 
         * FENCE 
         * EOF
         */

        // later to be used for the blockquote
        $blockquoteContent = [];


        foreach ($lines as $line) {
            $matched = false;

            // handlng code block 
            if ($insideCodeBlock == true) {
                // do stuff

                // closing fence 
                // match the $line(```) with the FENCE 
                if (preg_match('/^```\s*$/', $line, $matches)) {

                    // add existing to the tokesn 
                    $token = array(
                        'type' => 'CODE_BLOCK',
                        'language' => $codeLanguage,
                        // making content (array of lines) to string
                        'content' => implode("\n", $codeContent)
                    );
                    array_push($tokens, $token);

                    // yes then reset all 
                    $insideCodeBlock = false;
                    $codeLanguage = 'text';
                    $codeContent = [];


                    continue;
                }

                array_push($codeContent, $line);
                continue;
            }

            // now matching the lines with the rules 
            foreach ($this->rules as $tokenType => $pattern) {
                // if the rule is matched 
                if (preg_match($pattern, $line, $matches)) {

                    // flush the paragraph content if any
                    $this->flushParagraph($tokens, $paragraphContent);

                    $matched = true;
                    $token = array(
                        'type' => $tokenType,
                        'matches' => $matches
                    );

                    //verify is it code block that we matched 
                    if ($tokenType == 'FENCE') {
                        // flush the blockquote content if any
                        $this->flushBlockquote($tokens, $blockquoteContent);

                        $insideCodeBlock = true;
                        $codeLanguage = (($matches[1] ?? '') !== '')
                            ? $matches[1]
                            : 'text';
                        $codeContent = [];

                        //skip the outer loop 
                        continue 2;
                    } else if ($tokenType == 'BLOCKQUOTE') {
                        // add the content to the blockquote content
                        array_push($blockquoteContent, $matches[1]);
                        continue 2;
                    }

                    // flush the blockquote content if any
                    $this->flushBlockquote($tokens, $blockquoteContent);

                    array_push($tokens, $token);

                    break;
                }
            }

            //check if it is not matched 
            if ($matched == false) {

                // flush any pending blockquote before starting a paragraph
                $this->flushBlockquote($tokens, $blockquoteContent);

                //mark it as unknown 
                array_push($paragraphContent, $line);
            }
        }


        // code fence is not closed
        if ($insideCodeBlock) {
            $token = [
                'type' => 'CODE_BLOCK',
                'language' => $codeLanguage,
                'content' => implode("\n", $codeContent)
            ];
            array_push($tokens, $token);
        }

        // flush the blockquote content if any at the end of the file
        $this->flushBlockquote($tokens, $blockquoteContent);

        // flush the paragraph content if any at the end of the file
        $this->flushParagraph($tokens, $paragraphContent);

        return $tokens;
    }
}
