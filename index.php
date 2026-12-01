<?php

session_start();

// simply check if the user is logged in, if not redirect to login page
if (!isset($_SESSION['user_id'])) {
    header('Location: ./login.html');
    exit;
}

?><!doctype html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />

        <title>markflow</title>

        <link rel="stylesheet" href="./css/base.css" />
        <link rel="stylesheet" href="./css/app.css" />
    </head>

    <body>
        <main id="app" class="app">
            <!-- Application Header -->
            <header id="app-header" class="app-header">
                <h1 class="app-title">markflow</h1>

                <p class="app-description">
                    Markdown editor and document workspace
                </p>
            </header>

            <!-- Markdown Input Section -->
            <section id="editor-section" class="editor-section">
                <h2 class="section-title">Markdown Editor</h2>

                <form
                    id="markdown-form"
                    class="markdown-form"
                    enctype="multipart/form-data"
                >
                    <!-- Document Title -->
                    <div id="title-input-container" class="input-container">
                        <label for="document-title"> Document Title </label>

                        <input
                            type="text"
                            id="document-title"
                            name="title"
                            class="document-title-input"
                            placeholder="Untitled document"
                        />
                    </div>

                    <!-- Markdown Text Input -->
                    <div id="text-input-container" class="input-container">
                        <label for="markdown-input"> Write Markdown </label>

                        <textarea
                            id="markdown-input"
                            name="markdown"
                            class="markdown-input"
                            placeholder="# Document heading&#10;&#10;Write Markdown here..."
                            rows="15"
                        ></textarea>
                    </div>

                    <!-- File Upload -->
                    <div id="file-input-container" class="input-container">
                        <label for="markdown-file">
                            Or upload a Markdown file
                        </label>

                        <input
                            type="file"
                            id="markdown-file"
                            name="file"
                            class="markdown-file-input"
                            accept=".md,text/markdown,text/plain"
                        />
                    </div>

                    <!-- Editor Actions -->
                    <div id="editor-actions" class="editor-actions">
                        <button
                            type="submit"
                            id="render-button"
                            class="render-button"
                        >
                            Render Markdown
                        </button>

                        <button
                            type="button"
                            id="save-button"
                            class="save-button"
                        >
                            Save Document
                        </button>

                        <button
                            type="reset"
                            id="clear-button"
                            class="clear-button"
                        >
                            Clear
                        </button>
                    </div>
                </form>

                <p
                    id="editor-status"
                    class="editor-status"
                    role="status"
                    aria-live="polite"
                ></p>
            </section>

            <!-- Markdown Preview Section -->
            <section id="preview-section" class="preview-section">
                <header class="preview-header">
                    <h2 class="section-title">Preview</h2>
                </header>

                <div id="preview-container" class="preview-container">
                    <iframe
                        id="preview-frame"
                        class="preview-frame"
                        title="Rendered Markdown preview"
                        sandbox=""
                    ></iframe>
                </div>
            </section>

            <!-- Saved Documents Section -->
            <section id="documents-section" class="documents-section">
                <header class="documents-header">
                    <h2 class="section-title">Saved Documents</h2>

                    <button
                        type="button"
                        id="new-document-button"
                        class="new-document-button"
                    >
                        New Document
                    </button>
                </header>

                <ul id="documents-list" class="documents-list"></ul>

                <p
                    id="documents-status"
                    class="documents-status"
                    role="status"
                    aria-live="polite"
                ></p>
            </section>
        </main>

        <!-- API Integration -->
        <script src="./js/app.js"></script>
    </body>
</html>