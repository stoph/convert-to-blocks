<?php
/**
 * Convert WP All Import XML to WXR format for free WordPress importer
 * 
 * Usage: php convert-wpallimport-to-wxr.php <input.xml> [output.xml]
 */

// Require input file
if (!isset($argv[1])) {
    die("Error: Input file required.\n\nUsage: php convert-wpallimport-to-wxr.php <input.xml> [output.xml]\n\nExample:\n  php convert-wpallimport-to-wxr.php my-export.xml\n  php convert-wpallimport-to-wxr.php my-export.xml converted-output.xml\n");
}

$input_file = $argv[1];
$output_file = $argv[2] ?? 'WXR-Import-Ready.xml';

// Validate input file exists
if (!file_exists($input_file)) {
    die("Error: Input file '{$input_file}' not found.\n");
}

echo "Converting WP All Import XML to WXR format...\n";

// Load the XML file
$xml = simplexml_load_file($input_file);
if (!$xml) {
    die("Error: Could not load XML file\n");
}

// Start building WXR XML
$wxr = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$wxr .= '<rss version="2.0"' . "\n";
$wxr .= '    xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/"' . "\n";
$wxr .= '    xmlns:content="http://purl.org/rss/1.0/modules/content/"' . "\n";
$wxr .= '    xmlns:wfw="http://wellformedweb.org/CommentAPI/"' . "\n";
$wxr .= '    xmlns:dc="http://purl.org/dc/elements/1.1/"' . "\n";
$wxr .= '    xmlns:wp="http://wordpress.org/export/1.2/">' . "\n";
$wxr .= '<channel>' . "\n";
$wxr .= '<title>Imported from WP All Import</title>' . "\n";
$wxr .= '<link>http://localhost</link>' . "\n";
$wxr .= '<description>Converted from WP All Import format</description>' . "\n";
$wxr .= '<pubDate>' . date('r') . '</pubDate>' . "\n";
$wxr .= '<language>en-US</language>' . "\n";
$wxr .= '<wp:wxr_version>1.2</wp:wxr_version>' . "\n";
$wxr .= '<wp:base_site_url>http://localhost</wp:base_site_url>' . "\n";
$wxr .= '<wp:base_blog_url>http://localhost</wp:base_blog_url>' . "\n\n";

// Collect unique authors
$authors = [];
$categories = [];
$category_id = 1;

echo "Processing posts...\n";
$count = 0;

foreach ($xml->post as $post) {
    $count++;
    if ($count % 100 === 0) {
        echo "Processed {$count} posts...\n";
    }
    
    // Collect author info
    $author_id = (string)$post->AuthorID;
    if ($author_id && !isset($authors[$author_id])) {
        $authors[$author_id] = [
            'login' => (string)$post->AuthorUsername ?: 'admin',
            'email' => (string)$post->AuthorEmail ?: 'admin@localhost',
            'first_name' => (string)$post->AuthorFirstName,
            'last_name' => (string)$post->AuthorLastName,
        ];
    }
    
    // Collect categories
    $post_categories = (string)$post->Categories;
    if ($post_categories) {
        $cats = explode('|', $post_categories);
        foreach ($cats as $cat) {
            $cat = trim($cat);
            if ($cat && !isset($categories[$cat])) {
                $categories[$cat] = $category_id++;
            }
        }
    }
}

// Write authors
foreach ($authors as $id => $author) {
    $wxr .= '<wp:author>';
    $wxr .= '<wp:author_id>' . htmlspecialchars($id) . '</wp:author_id>';
    $wxr .= '<wp:author_login><![CDATA[' . $author['login'] . ']]></wp:author_login>';
    $wxr .= '<wp:author_email><![CDATA[' . $author['email'] . ']]></wp:author_email>';
    $display_name = trim($author['first_name'] . ' ' . $author['last_name']) ?: $author['login'];
    $wxr .= '<wp:author_display_name><![CDATA[' . $display_name . ']]></wp:author_display_name>';
    $wxr .= '<wp:author_first_name><![CDATA[' . $author['first_name'] . ']]></wp:author_first_name>';
    $wxr .= '<wp:author_last_name><![CDATA[' . $author['last_name'] . ']]></wp:author_last_name>';
    $wxr .= '</wp:author>' . "\n";
}

// Write categories
foreach ($categories as $name => $id) {
    $slug = sanitize_slug($name);
    $wxr .= '<wp:category>';
    $wxr .= '<wp:term_id>' . $id . '</wp:term_id>';
    $wxr .= '<wp:category_nicename><![CDATA[' . $slug . ']]></wp:category_nicename>';
    $wxr .= '<wp:category_parent></wp:category_parent>';
    $wxr .= '<wp:cat_name><![CDATA[' . htmlspecialchars($name) . ']]></wp:cat_name>';
    $wxr .= '</wp:category>' . "\n";
}

echo "\nConverting posts to WXR format...\n";
$count = 0;

// Write posts
foreach ($xml->post as $post) {
    $count++;
    if ($count % 100 === 0) {
        echo "Converted {$count} posts...\n";
    }
    
    $wxr .= '<item>' . "\n";
    $wxr .= '<title>' . htmlspecialchars((string)$post->Title) . '</title>' . "\n";
    $wxr .= '<link>' . htmlspecialchars((string)$post->Permalink) . '</link>' . "\n";
    $wxr .= '<pubDate>' . date('r', strtotime((string)$post->Date)) . '</pubDate>' . "\n";
    $wxr .= '<dc:creator><![CDATA[' . ((string)$post->AuthorUsername ?: 'admin') . ']]></dc:creator>' . "\n";
    $wxr .= '<guid isPermaLink="false">' . htmlspecialchars((string)$post->Permalink) . '</guid>' . "\n";
    $wxr .= '<description></description>' . "\n";
    $wxr .= '<content:encoded><![CDATA[' . (string)$post->Content . ']]></content:encoded>' . "\n";
    $wxr .= '<excerpt:encoded><![CDATA[' . (string)$post->Excerpt . ']]></excerpt:encoded>' . "\n";
    $wxr .= '<wp:post_id>' . (string)$post->ID . '</wp:post_id>' . "\n";
    $wxr .= '<wp:post_date><![CDATA[' . (string)$post->Date . ' 00:00:00]]></wp:post_date>' . "\n";
    $wxr .= '<wp:post_date_gmt><![CDATA[' . (string)$post->Date . ' 00:00:00]]></wp:post_date_gmt>' . "\n";
    $wxr .= '<wp:post_modified><![CDATA[' . (string)$post->PostModifiedDate . ' 00:00:00]]></wp:post_modified>' . "\n";
    $wxr .= '<wp:post_modified_gmt><![CDATA[' . (string)$post->PostModifiedDate . ' 00:00:00]]></wp:post_modified_gmt>' . "\n";
    $wxr .= '<wp:comment_status><![CDATA[' . (string)$post->CommentStatus . ']]></wp:comment_status>' . "\n";
    $wxr .= '<wp:ping_status><![CDATA[' . (string)$post->PingStatus . ']]></wp:ping_status>' . "\n";
    $wxr .= '<wp:post_name><![CDATA[' . (string)$post->Slug . ']]></wp:post_name>' . "\n";
    $wxr .= '<wp:status><![CDATA[' . (string)$post->Status . ']]></wp:status>' . "\n";
    $wxr .= '<wp:post_parent>' . (string)$post->Parent . '</wp:post_parent>' . "\n";
    $wxr .= '<wp:menu_order>' . (string)$post->Order . '</wp:menu_order>' . "\n";
    $wxr .= '<wp:post_type><![CDATA[' . (string)$post->PostType . ']]></wp:post_type>' . "\n";
    $wxr .= '<wp:post_password><![CDATA[]]></wp:post_password>' . "\n";
    $wxr .= '<wp:is_sticky>0</wp:is_sticky>' . "\n";
    
    // Add categories
    $post_categories = (string)$post->Categories;
    if ($post_categories) {
        $cats = explode('|', $post_categories);
        foreach ($cats as $cat) {
            $cat = trim($cat);
            if ($cat && isset($categories[$cat])) {
                $slug = sanitize_slug($cat);
                $wxr .= '<category domain="category" nicename="' . htmlspecialchars($slug) . '"><![CDATA[' . htmlspecialchars($cat) . ']]></category>' . "\n";
            }
        }
    }
    
    // Add tags
    $post_tags = (string)$post->Tags;
    if ($post_tags) {
        $tags = explode('|', $post_tags);
        foreach ($tags as $tag) {
            $tag = trim($tag);
            if ($tag) {
                $slug = sanitize_slug($tag);
                $wxr .= '<category domain="post_tag" nicename="' . htmlspecialchars($slug) . '"><![CDATA[' . htmlspecialchars($tag) . ']]></category>' . "\n";
            }
        }
    }
    
    // Add custom fields (Yoast SEO, etc.)
    $custom_fields = [
        '_yoast_wpseo_content_score',
        '_yoast_wpseo_primary_category',
        '_yoast_wpseo_metadesc',
        '_yoast_wpseo_focuskw',
        '_yoast_wpseo_title',
        '_wp_old_date',
        '_wp_old_slug'
    ];
    
    foreach ($custom_fields as $field) {
        $field_clean = str_replace('_', '', $field);
        if (isset($post->$field) && (string)$post->$field !== '') {
            $wxr .= '<wp:postmeta>' . "\n";
            $wxr .= '<wp:meta_key><![CDATA[' . $field . ']]></wp:meta_key>' . "\n";
            $wxr .= '<wp:meta_value><![CDATA[' . (string)$post->$field . ']]></wp:meta_value>' . "\n";
            $wxr .= '</wp:postmeta>' . "\n";
        }
    }
    
    // Add featured image if present
    if (!empty((string)$post->ImageFeatured)) {
        $wxr .= '<wp:postmeta>' . "\n";
        $wxr .= '<wp:meta_key><![CDATA[_thumbnail_url]]></wp:meta_key>' . "\n";
        $wxr .= '<wp:meta_value><![CDATA[' . (string)$post->ImageFeatured . ']]></wp:meta_value>' . "\n";
        $wxr .= '</wp:postmeta>' . "\n";
    }
    
    $wxr .= '</item>' . "\n\n";
}

$wxr .= '</channel>' . "\n";
$wxr .= '</rss>' . "\n";

// Write to file
file_put_contents($output_file, $wxr);

echo "\nConversion complete!\n";
echo "Total posts converted: {$count}\n";
echo "Output file: {$output_file}\n";
echo "\nYou can now import this file using:\n";
echo "WordPress Dashboard → Tools → Import → WordPress Importer\n";

function sanitize_slug($string) {
    $string = strtolower($string);
    $string = preg_replace('/[^a-z0-9\s-]/', '', $string);
    $string = preg_replace('/[\s-]+/', '-', $string);
    $string = trim($string, '-');
    return $string;
}

