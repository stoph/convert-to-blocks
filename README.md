# WordPress Import & Block Conversion Guide

Convert WP All Import XML to WordPress native format and Gutenberg blocks — no paid plugins required.

## Overview

This package provides a script to convert Classic Editor content to Gutenberg blocks after WordPress import. Also includes a utility to convert WP All Import exports to WXR format if needed.

## What's Included

| File | Purpose |
|------|---------|
| `convert-to-blocks.php` | WP-CLI script to convert Classic Editor → Gutenberg blocks |
| `convert-wpallimport-to-wxr.php` | Utility: Convert WP All Import XML to WXR format (optional) |

## Quick Start

### Step 1: Import Posts

1. Log in to your WordPress site
2. Go to **Tools → Import → WordPress**
3. If not installed, click "Install Now" then "Run Importer"
4. Upload your WXR format XML file
5. Assign authors or create new ones
6. Check "Download and import file attachments" (optional)
7. Click **Submit**

### Step 2: Convert to Gutenberg Blocks

Upload `convert-to-blocks.php` to your WordPress root directory, then run:

```bash
wp eval-file convert-to-blocks.php
```

The script will:
- Process all posts in your database
- Skip posts already in block format
- Convert Classic Editor HTML to proper Gutenberg blocks
- Show progress every 50 posts
- Report summary of converted/skipped/errors

## What Gets Converted

### Content Preserved
✅ Post titles, content, dates  
✅ Authors (all original authors preserved)  
✅ Categories and tags  
✅ Permalinks/slugs  
✅ Post status (publish/draft/etc)  
✅ Yoast SEO metadata  
✅ Featured image references  
✅ Custom fields

### Block Conversion
The script properly handles:
- **Paragraphs** → `<!-- wp:paragraph -->` blocks
- **Headings** (h1-h6) → `<!-- wp:heading -->` blocks
- **Lists** (ul/ol) → `<!-- wp:list -->` blocks
- **Blockquotes** → `<!-- wp:quote -->` blocks
- **Code blocks** → `<!-- wp:code -->` blocks
- **Line breaks** → Converted to `<br>` tags within paragraphs
- **Mixed content** → Properly separates inline/block elements

## Conversion Script Features

### Intelligent HTML Parsing
- Uses DOMDocument for proper HTML structure parsing
- Respects paragraph boundaries (double line breaks)
- Handles nested and mixed inline/block elements
- Preserves formatting within paragraphs

### Example Conversion

**Before (Classic Editor):**
```html
<strong>Panelists</strong>
<ul>
  <li>Henrik De Gyor</li>
  <li>Gerard Dache</li>
</ul>
<strong>When: </strong>
June 27, 2017; 1:00 p.m.
```

**After (Gutenberg Blocks):**
```html
<!-- wp:paragraph -->
<p><strong>Panelists</strong></p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list">
  <li>Henrik De Gyor</li>
  <li>Gerard Dache</li>
</ul>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p><strong>When: </strong><br>
June 27, 2017; 1:00 p.m.</p>
<!-- /wp:paragraph -->
```

## Testing Checklist

- [ ] Import completed without errors
- [ ] Post count matches expected total
- [ ] Categories imported correctly
- [ ] Authors assigned properly
- [ ] Content displays correctly
- [ ] Run block conversion script
- [ ] Verify random posts have valid blocks
- [ ] Check internal links still work
- [ ] Test on staging before production

## Troubleshooting

### Import times out
```php
// Add to wp-config.php
ini_set('memory_limit', '512M');
set_time_limit(300);
```

Or split the XML file into smaller chunks.

### Posts missing after import
- Check **Posts → All Posts** with different status filters
- Look for draft, private, or pending posts
- Review import log for errors

### Images not importing
- Image URLs must be accessible during import
- Consider manual image migration
- Check file permissions on uploads directory

### "Block contains unexpected or invalid content" error
- Re-run the conversion script
- The updated script properly handles mixed HTML
- Check specific post and report any edge cases

## Technical Notes

### Database Backup
**Always backup your database before running conversions.** Use:

```bash
wp db export backup.sql
```

### Batch Processing
For very large sites, process in batches:

```bash
# Process first 100 posts
wp post list --format=ids --post_type=post --posts_per_page=100 --paged=1 | \
  xargs -I {} wp eval-file convert-to-blocks.php
```

## Additional Utility: WP All Import to WXR Converter

If you need to convert a different WP All Import XML export to WXR format:

```bash
php convert-wpallimport-to-wxr.php <input.xml> [output.xml]

# Examples:
php convert-wpallimport-to-wxr.php my-export.xml
php convert-wpallimport-to-wxr.php my-export.xml my-output.xml
```

This utility converts WP All Import's custom XML format to WordPress native WXR format so you can use the free built-in WordPress importer instead of the paid WP All Import plugin.


