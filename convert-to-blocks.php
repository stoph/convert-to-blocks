<?php
/**
 * Convert Classic Editor posts to Gutenberg blocks using WP-CLI
 * 
 * Usage:
 *   wp eval-file convert-to-blocks.php
 * 
 * Or run directly:
 *   wp eval-file convert-to-blocks.php --url=your-site-url
 */

// Ensure we're in WP-CLI context
if (!defined('WP_CLI')) {
    die('This script must be run via WP-CLI: wp eval-file convert-to-blocks.php');
}

// Get all published posts
$posts = get_posts([
    'post_type' => 'post',
    'post_status' => 'any', // Include all statuses
    'posts_per_page' => -1,
    'fields' => 'ids'
]);

$total = count($posts);
$converted = 0;
$skipped = 0;
$errors = 0;

WP_CLI::line("Found {$total} posts to process...");

foreach ($posts as $post_id) {
    $post = get_post($post_id);
    
    if (!$post) {
        $errors++;
        continue;
    }
    
    // Check if already in block format
    if (has_blocks($post->post_content)) {
        $skipped++;
        continue;
    }
    
    // Skip empty content
    if (empty(trim($post->post_content))) {
        $skipped++;
        continue;
    }
    
    // Convert using WordPress's built-in conversion
    // This uses the same mechanism as when you open a Classic Editor post in Gutenberg
    $converted_content = convert_classic_to_blocks($post->post_content);
    
    // Update the post
    $result = wp_update_post([
        'ID' => $post_id,
        'post_content' => $converted_content,
    ], true);
    
    if (is_wp_error($result)) {
        WP_CLI::warning("Error converting post ID {$post_id}: " . $result->get_error_message());
        $errors++;
    } else {
        $converted++;
        if ($converted % 50 === 0) {
            WP_CLI::line("Progress: {$converted}/{$total} converted...");
        }
    }
}

WP_CLI::success("Conversion complete!");
WP_CLI::line("Total posts: {$total}");
WP_CLI::line("Converted: {$converted}");
WP_CLI::line("Skipped (already blocks or empty): {$skipped}");
WP_CLI::line("Errors: {$errors}");

/**
 * Convert Classic Editor HTML to Gutenberg blocks
 * Properly parses HTML structure to create valid block markup
 */
function convert_classic_to_blocks($content) {
    if (empty(trim($content))) {
        return '';
    }
    
    $content = trim($content);
    
    // First, split by double line breaks to respect paragraph separation
    $sections = preg_split('/\n\s*\n+/', $content);
    $all_blocks = [];
    
    foreach ($sections as $section) {
        $section = trim($section);
        if (empty($section)) {
            continue;
        }
        
        // Process each section separately
        $blocks = process_html_section($section);
        $all_blocks = array_merge($all_blocks, $blocks);
    }
    
    return implode("\n\n", $all_blocks);
}

/**
 * Process a single HTML section into blocks
 */
function process_html_section($content) {
    // Parse HTML using DOMDocument
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML(
        '<?xml encoding="UTF-8"><div>' . $content . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();
    
    $wrapper = $dom->getElementsByTagName('div')->item(0);
    if (!$wrapper || !$wrapper->hasChildNodes()) {
        return [wrap_paragraph($content)];
    }
    
    $blocks = [];
    $text_buffer = '';
    
    foreach ($wrapper->childNodes as $node) {
        $result = process_node($node, $dom, $text_buffer);
        
        if ($result['flush_buffer'] && !empty(trim($text_buffer))) {
            $blocks[] = wrap_paragraph($text_buffer);
            $text_buffer = '';
        }
        
        if (!empty($result['block'])) {
            $blocks[] = $result['block'];
        }
        
        if (!empty($result['buffer'])) {
            $text_buffer .= $result['buffer'];
        }
    }
    
    // Flush remaining buffer
    if (!empty(trim($text_buffer))) {
        $blocks[] = wrap_paragraph($text_buffer);
    }
    
    return $blocks;
}

/**
 * Process individual DOM nodes and convert to blocks
 */
function process_node($node, $dom, &$text_buffer) {
    $result = ['block' => '', 'buffer' => '', 'flush_buffer' => false];
    
    // Text nodes go into buffer
    if ($node->nodeType === XML_TEXT_NODE) {
        $text = $node->textContent;
        if (!empty(trim($text))) {
            $result['buffer'] = $text;
        }
        return $result;
    }
    
    if ($node->nodeType !== XML_ELEMENT_NODE) {
        return $result;
    }
    
    $tag = strtolower($node->nodeName);
    $html = $dom->saveHTML($node);
    
    // Block-level elements - flush buffer and create block
    switch ($tag) {
        case 'h1':
        case 'h2':
        case 'h3':
        case 'h4':
        case 'h5':
        case 'h6':
            $result['flush_buffer'] = true;
            $level = (int)substr($tag, 1);
            $text = $node->textContent;
            $result['block'] = "<!-- wp:heading {\"level\":{$level}} -->\n<h{$level}>{$text}</h{$level}>\n<!-- /wp:heading -->";
            break;
        
        case 'ul':
            $result['flush_buffer'] = true;
            $result['block'] = "<!-- wp:list -->\n" . str_replace('<ul>', '<ul class="wp-block-list">', $html) . "\n<!-- /wp:list -->";
            break;
        
        case 'ol':
            $result['flush_buffer'] = true;
            $result['block'] = "<!-- wp:list {\"ordered\":true} -->\n" . str_replace('<ol>', '<ol class="wp-block-list">', $html) . "\n<!-- /wp:list -->";
            break;
        
        case 'blockquote':
            $result['flush_buffer'] = true;
            $inner = $dom->saveHTML($node);
            $result['block'] = "<!-- wp:quote -->\n" . str_replace('<blockquote>', '<blockquote class="wp-block-quote">', $inner) . "\n<!-- /wp:quote -->";
            break;
        
        case 'pre':
            $result['flush_buffer'] = true;
            $result['block'] = "<!-- wp:code -->\n<pre class=\"wp-block-code\"><code>" . htmlspecialchars($node->textContent) . "</code></pre>\n<!-- /wp:code -->";
            break;
        
        case 'p':
            $result['flush_buffer'] = true;
            $inner_html = '';
            foreach ($node->childNodes as $child) {
                $inner_html .= $dom->saveHTML($child);
            }
            $result['block'] = wrap_paragraph($inner_html);
            break;
        
        case 'div':
            $result['flush_buffer'] = true;
            $inner_html = '';
            foreach ($node->childNodes as $child) {
                $inner_html .= $dom->saveHTML($child);
            }
            if (!empty(trim($inner_html))) {
                $result['block'] = wrap_paragraph($inner_html);
            }
            break;
        
        // Inline elements go into buffer
        default:
            $result['buffer'] = $html;
            break;
    }
    
    return $result;
}

/**
 * Wrap content in paragraph block, converting line breaks to <br>
 */
function wrap_paragraph($content) {
    $content = trim($content);
    if (empty($content)) {
        return '';
    }
    
    // Convert single line breaks to <br> tags (preserving existing <br> tags)
    $content = preg_replace('/(?<!>)\n(?!<)/', '<br>', $content);
    
    // Ensure content is wrapped in <p> tags
    if (!preg_match('/^<p[^>]*>/i', $content)) {
        $content = '<p>' . $content . '</p>';
    }
    
    return "<!-- wp:paragraph -->\n{$content}\n<!-- /wp:paragraph -->";
}

