<?php
/**
 * Single source of truth for every editable content type.
 * The admin UI builds its forms from this (GET admin/api.php?route=schema) and the server validates with it.
 *
 * Field kinds: text, textarea, md, html, select, date, number, checkbox, icon, image, url, slug, lines, tags,
 *              repeat (list of sub-objects, needs 'fields'), sections (page builder, needs 'types')
 * Field keys:  t kind · l label · req required · max max length / max items · hint · side (sidebar) · opts (select)
 *              list (suggestions) · fields (repeat) · rows · showIf [field, value] · def default
 */
function tfl_schema_build() {
    $status = ['t' => 'select', 'l' => 'Status', 'opts' => ['published', 'draft'], 'def' => 'published', 'side' => 1, 'hint' => 'Drafts are not generated on the public site.'];
    $slug = function ($hint = 'Leave blank to generate from the title.') { return ['t' => 'slug', 'l' => 'URL slug', 'max' => 80, 'side' => 1, 'hint' => $hint]; };
    $btn = ['t' => 'repeat', 'l' => 'Buttons', 'max' => 4, 'fields' => [
        'label' => ['t' => 'text', 'l' => 'Label', 'req' => 1, 'max' => 60],
        'url' => ['t' => 'url', 'l' => 'Link', 'req' => 1, 'hint' => 'Page path like contact/ or training/, a #anchor, https://…, mailto: or tel:'],
        'style' => ['t' => 'select', 'l' => 'Style', 'opts' => ['primary', 'outline', 'light'], 'def' => 'primary']]];
    $bg = ['t' => 'select', 'l' => 'Background', 'opts' => ['white', 'ice', 'dark'], 'def' => 'white'];
    $anchor = ['t' => 'text', 'l' => 'Anchor id (optional)', 'max' => 40, 'hint' => 'Lets other pages link to this section with #id.'];
    $faqs = ['t' => 'repeat', 'l' => 'FAQs', 'max' => 20, 'fields' => ['q' => ['t' => 'text', 'l' => 'Question', 'req' => 1, 'max' => 240], 'a' => ['t' => 'textarea', 'l' => 'Answer', 'req' => 1, 'max' => 2000, 'rows' => 3]]];
    $eyebrow = ['t' => 'text', 'l' => 'Eyebrow (small label)', 'max' => 80];
    $title = ['t' => 'text', 'l' => 'Heading', 'max' => 200];
    $intro = ['t' => 'textarea', 'l' => 'Intro text', 'max' => 800, 'rows' => 2];

    $sectionTypes = [
        'hero' => ['label' => 'Hero banner', 'icon' => 'view_carousel', 'fields' => [
            'eyebrow' => $eyebrow, 'title' => ['t' => 'text', 'l' => 'Title', 'req' => 1, 'max' => 200], 'highlight' => ['t' => 'text', 'l' => 'Highlighted part of title (shown in blue, added after the title)', 'max' => 120],
            'text' => ['t' => 'textarea', 'l' => 'Subtitle', 'max' => 800, 'rows' => 3], 'buttons' => $btn,
            'background_image' => ['t' => 'image', 'l' => 'Background photo (optional)'], 'background_alt' => ['t' => 'text', 'l' => 'Background image description', 'max' => 200],
            'badges' => ['t' => 'repeat', 'l' => 'Trust badges', 'max' => 6, 'fields' => ['icon' => ['t' => 'icon', 'l' => 'Icon'], 'text' => ['t' => 'text', 'l' => 'Text', 'req' => 1, 'max' => 60]]],
            'image' => ['t' => 'image', 'l' => 'Image (optional)'], 'image_alt' => ['t' => 'text', 'l' => 'Image description (alt text)', 'max' => 200], 'image_caption' => ['t' => 'text', 'l' => 'Image frame caption', 'max' => 60],
            'stats' => ['t' => 'repeat', 'l' => 'Stat cards (shown when there is no image)', 'max' => 4, 'fields' => ['value' => ['t' => 'text', 'l' => 'Value', 'req' => 1, 'max' => 24], 'label' => ['t' => 'text', 'l' => 'Label', 'max' => 80], 'note' => ['t' => 'text', 'l' => 'Note', 'max' => 80], 'image' => ['t' => 'image', 'l' => 'Stat background photo (optional)'], 'image_alt' => ['t' => 'text', 'l' => 'Image description', 'max' => 200]]],
            'anchor' => $anchor]],
        'text' => ['label' => 'Rich text', 'icon' => 'notes', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'body' => ['t' => 'md', 'l' => 'Text (Markdown)', 'req' => 1, 'max' => 40000],
            'align' => ['t' => 'select', 'l' => 'Alignment', 'opts' => ['left', 'center'], 'def' => 'left'], 'bg' => $bg, 'anchor' => $anchor]],
        'cards' => ['label' => 'Card grid', 'icon' => 'grid_view', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro,
            'columns' => ['t' => 'select', 'l' => 'Columns', 'opts' => ['2', '3', '4'], 'def' => '3'],
            'items' => ['t' => 'repeat', 'l' => 'Cards', 'max' => 12, 'fields' => ['icon' => ['t' => 'icon', 'l' => 'Icon'], 'tag' => ['t' => 'text', 'l' => 'Small tag', 'max' => 40], 'title' => ['t' => 'text', 'l' => 'Title', 'req' => 1, 'max' => 120],
                'image' => ['t' => 'image', 'l' => 'Card image (optional)'], 'image_alt' => ['t' => 'text', 'l' => 'Image description', 'max' => 200],
                'text' => ['t' => 'textarea', 'l' => 'Text', 'max' => 700, 'rows' => 3], 'link_label' => ['t' => 'text', 'l' => 'Link label', 'max' => 60], 'link_url' => ['t' => 'url', 'l' => 'Link']]],
            'bg' => $bg, 'anchor' => $anchor]],
        'steps' => ['label' => 'Numbered steps / phases', 'icon' => 'format_list_numbered', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro,
            'items' => ['t' => 'repeat', 'l' => 'Steps', 'max' => 8, 'fields' => ['kicker' => ['t' => 'text', 'l' => 'Label (e.g. Weeks 1–2)', 'max' => 40], 'title' => ['t' => 'text', 'l' => 'Title', 'req' => 1, 'max' => 120], 'text' => ['t' => 'textarea', 'l' => 'Text', 'max' => 600, 'rows' => 3], 'image' => ['t' => 'image', 'l' => 'Step image (optional)'], 'image_alt' => ['t' => 'text', 'l' => 'Image description', 'max' => 200]]],
            'bg' => $bg, 'anchor' => $anchor]],
        'stats' => ['label' => 'Stats strip', 'icon' => 'monitoring', 'fields' => ['title' => $title, 'items' => ['t' => 'repeat', 'l' => 'Stats', 'max' => 6, 'fields' => ['value' => ['t' => 'text', 'l' => 'Value', 'req' => 1, 'max' => 24], 'label' => ['t' => 'textarea', 'l' => 'Label', 'max' => 300, 'rows' => 2], 'note' => ['t' => 'text', 'l' => 'Note', 'max' => 80], 'image' => ['t' => 'image', 'l' => 'Stat tile photo (optional)'], 'image_alt' => ['t' => 'text', 'l' => 'Image description', 'max' => 200]]],
            'bg' => $bg, 'anchor' => $anchor]],
        'split' => ['label' => 'Text + image', 'icon' => 'vertical_split', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'body' => ['t' => 'md', 'l' => 'Text (Markdown)', 'max' => 20000], 'bullets' => ['t' => 'lines', 'l' => 'Bullet points', 'hint' => 'One per line.', 'max' => 10],
            'image' => ['t' => 'image', 'l' => 'Image'], 'image_alt' => ['t' => 'text', 'l' => 'Image description (alt text)', 'max' => 200], 'image_side' => ['t' => 'select', 'l' => 'Image position', 'opts' => ['right', 'left'], 'def' => 'right'],
            'button_label' => ['t' => 'text', 'l' => 'Button label', 'max' => 60], 'button_url' => ['t' => 'url', 'l' => 'Button link'], 'bg' => $bg, 'anchor' => $anchor]],
        'figure' => ['label' => 'Featured image / chart', 'icon' => 'image', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro, 'image' => ['t' => 'image', 'l' => 'Image', 'req' => 1], 'image_alt' => ['t' => 'text', 'l' => 'Image description (alt text)', 'max' => 200],
            'stats' => ['t' => 'repeat', 'l' => 'Highlights under the image', 'max' => 6, 'fields' => ['value' => ['t' => 'text', 'l' => 'Value', 'req' => 1, 'max' => 24], 'label' => ['t' => 'text', 'l' => 'Label', 'max' => 80], 'note' => ['t' => 'text', 'l' => 'Note', 'max' => 80], 'image' => ['t' => 'image', 'l' => 'Stat background photo (optional)'], 'image_alt' => ['t' => 'text', 'l' => 'Image description', 'max' => 200]]], 'bg' => $bg, 'anchor' => $anchor]],
        'testimonials' => ['label' => 'Customer testimonials (auto)', 'icon' => 'format_quote', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro,
            'tag' => ['t' => 'text', 'l' => 'Show testimonials tagged', 'max' => 60, 'hint' => 'e.g. home, consulting, training. Leave blank to show featured ones.'], 'limit' => ['t' => 'number', 'l' => 'Maximum to show', 'def' => 3],
            'background_image' => ['t' => 'image', 'l' => 'Section background photo (optional)'], 'background_alt' => ['t' => 'text', 'l' => 'Background image description', 'max' => 200], 'bg' => $bg, 'anchor' => $anchor]],
        'cases' => ['label' => 'Latest case studies (auto)', 'icon' => 'workspace_premium', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro, 'limit' => ['t' => 'number', 'l' => 'How many', 'def' => 3], 'bg' => $bg, 'anchor' => $anchor]],
        'posts' => ['label' => 'Latest insights (auto)', 'icon' => 'article', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro, 'limit' => ['t' => 'number', 'l' => 'How many', 'def' => 3], 'bg' => $bg, 'anchor' => $anchor]],
        'courses' => ['label' => 'Training courses (auto)', 'icon' => 'school', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro, 'matrix' => ['t' => 'checkbox', 'l' => 'Also show the comparison table', 'def' => 1], 'bg' => $bg, 'anchor' => $anchor]],
        'services' => ['label' => 'Consulting services (auto)', 'icon' => 'insights', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro, 'bg' => $bg, 'anchor' => $anchor]],
        'team' => ['label' => 'Team / leadership', 'icon' => 'groups', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro,
            'background_image' => ['t' => 'image', 'l' => 'Section background photo (optional)'], 'background_alt' => ['t' => 'text', 'l' => 'Background image description', 'max' => 200],
            'members' => ['t' => 'repeat', 'l' => 'People', 'max' => 12, 'fields' => ['name' => ['t' => 'text', 'l' => 'Name', 'req' => 1, 'max' => 80], 'role' => ['t' => 'text', 'l' => 'Role', 'max' => 120], 'bio' => ['t' => 'textarea', 'l' => 'Short bio', 'max' => 600, 'rows' => 3], 'image' => ['t' => 'image', 'l' => 'Photo (optional)'], 'image_alt' => ['t' => 'text', 'l' => 'Photo description', 'max' => 180]]],
            'bg' => $bg, 'anchor' => $anchor]],
        'newsletter' => ['label' => 'Newsletter signup', 'icon' => 'mark_email_read', 'fields' => ['title' => ['t' => 'text', 'l' => 'Heading', 'req' => 1, 'max' => 120, 'def' => 'Executive Engineering Briefing'], 'text' => ['t' => 'textarea', 'l' => 'Text', 'max' => 400, 'rows' => 2, 'def' => 'Monthly field telemetry, benchmarks and architectural post-mortems. No sponsored content.'], 'anchor' => $anchor]],
        'faq' => ['label' => 'FAQ', 'icon' => 'help', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'items' => $faqs, 'bg' => $bg, 'anchor' => $anchor]],
        'timeline' => ['label' => 'Vertical timeline', 'icon' => 'timeline', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro,
            'items' => ['t' => 'repeat', 'l' => 'Entries', 'max' => 12, 'fields' => ['kicker' => ['t' => 'text', 'l' => 'Label / date', 'max' => 40], 'title' => ['t' => 'text', 'l' => 'Title', 'req' => 1, 'max' => 120], 'text' => ['t' => 'textarea', 'l' => 'Text', 'max' => 600, 'rows' => 3]]], 'bg' => $bg, 'anchor' => $anchor]],
        'offices' => ['label' => 'Office locations (from Settings)', 'icon' => 'location_city', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro, 'bg' => $bg, 'anchor' => $anchor]],
        'contact_form' => ['label' => 'Contact form + details', 'icon' => 'contact_mail', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro,
            'background_image' => ['t' => 'image', 'l' => 'Section background photo (optional)'], 'background_alt' => ['t' => 'text', 'l' => 'Background image description', 'max' => 200], 'anchor' => $anchor]],
        'cta' => ['label' => 'Call-to-action band', 'icon' => 'campaign', 'fields' => ['title' => ['t' => 'text', 'l' => 'Heading', 'req' => 1, 'max' => 200], 'text' => $intro,
            'button_label' => ['t' => 'text', 'l' => 'Button label', 'max' => 60, 'def' => 'Book a Discovery Call'], 'button_url' => ['t' => 'url', 'l' => 'Button link', 'def' => 'contact/index.html#booking-form'],
            'button2_label' => ['t' => 'text', 'l' => 'Second button label', 'max' => 60], 'button2_url' => ['t' => 'url', 'l' => 'Second button link'],
            'background_image' => ['t' => 'image', 'l' => 'Background photo (optional)'], 'background_alt' => ['t' => 'text', 'l' => 'Background image description', 'max' => 200], 'anchor' => $anchor]],
        'evidence' => ['label' => 'Evidence band (cited statistics)', 'icon' => 'fact_check', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro,
            'items' => ['t' => 'repeat', 'l' => 'Statistics', 'max' => 6, 'fields' => [
                'figure' => ['t' => 'text', 'l' => 'Figure (e.g. ~90%)', 'req' => 1, 'max' => 24],
                'claim' => ['t' => 'textarea', 'l' => 'What it says', 'req' => 1, 'max' => 300, 'rows' => 2],
                'source' => ['t' => 'text', 'l' => 'Source (shown under the card)', 'max' => 160, 'hint' => 'Never publish a figure without one.'],
                'source_url' => ['t' => 'url', 'l' => 'Source link'],
                'accent' => ['t' => 'checkbox', 'l' => 'Highlight this one in amber']]],
            'note' => ['t' => 'textarea', 'l' => 'Footnote under the band', 'max' => 500, 'rows' => 2], 'bg' => $bg, 'anchor' => $anchor]],
        'diagram' => ['label' => 'Diagram / inline SVG figure', 'icon' => 'schema', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro,
            'image' => ['t' => 'image', 'l' => 'SVG or image', 'req' => 1, 'hint' => 'SVG files from assets/img/art/ are inlined so they stay crisp at any size.'],
            'image_alt' => ['t' => 'text', 'l' => 'Image description (alt text)', 'max' => 200],
            'legend' => ['t' => 'lines', 'l' => 'Legend entries', 'hint' => 'One per line, in diagram order.', 'max' => 6],
            'caption' => ['t' => 'textarea', 'l' => 'Caption / source note', 'max' => 400, 'rows' => 2],
            'width' => ['t' => 'select', 'l' => 'Width', 'opts' => ['wide', 'narrow'], 'def' => 'wide'], 'bg' => $bg, 'anchor' => $anchor]],
        'compare' => ['label' => 'Comparison columns', 'icon' => 'compare_arrows', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro,
            'left_title' => ['t' => 'text', 'l' => 'Left column heading', 'max' => 60, 'def' => 'We will'],
            'left_items' => ['t' => 'lines', 'l' => 'Left column points', 'max' => 10],
            'right_title' => ['t' => 'text', 'l' => 'Right column heading', 'max' => 60, 'def' => 'We will not'],
            'right_items' => ['t' => 'lines', 'l' => 'Right column points', 'max' => 10],
            'note' => ['t' => 'textarea', 'l' => 'Footnote', 'max' => 400, 'rows' => 2], 'bg' => $bg, 'anchor' => $anchor]],
        'checklist' => ['label' => 'Diagnostic checklist', 'icon' => 'checklist', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro,
            'items' => ['t' => 'repeat', 'l' => 'Questions', 'max' => 8, 'fields' => [
                'question' => ['t' => 'text', 'l' => 'Question', 'req' => 1, 'max' => 200],
                'why' => ['t' => 'textarea', 'l' => 'Why it matters', 'max' => 400, 'rows' => 2]]],
            'foot_text' => ['t' => 'textarea', 'l' => 'Closing line', 'max' => 300, 'rows' => 2],
            'foot_label' => ['t' => 'text', 'l' => 'Closing button label', 'max' => 60],
            'foot_url' => ['t' => 'url', 'l' => 'Closing button link'], 'bg' => $bg, 'anchor' => $anchor]],
        'matrix' => ['label' => 'Comparison table', 'icon' => 'table_chart', 'fields' => ['eyebrow' => $eyebrow, 'title' => $title, 'text' => $intro,
            'headers' => ['t' => 'text', 'l' => 'Column headers', 'max' => 300, 'hint' => 'Separate columns with a vertical bar, e.g. Metric | Counter-metric | What it prevents'],
            'rows' => ['t' => 'lines', 'l' => 'Rows', 'hint' => 'One row per line, columns separated with a vertical bar.', 'max' => 20],
            'note' => ['t' => 'textarea', 'l' => 'Note under the table', 'max' => 400, 'rows' => 2], 'bg' => $bg, 'anchor' => $anchor]],
        'html' => ['label' => 'Custom HTML (advanced)', 'icon' => 'code', 'fields' => ['html' => ['t' => 'html', 'l' => 'HTML', 'req' => 1, 'max' => 60000, 'rows' => 12, 'hint' => 'Advanced. Only styles already in the site CSS are available (Tailwind classes used elsewhere). Do not paste untrusted code.'], 'anchor' => $anchor]],
    ];

    $lines = function ($l, $hint = 'One per line.', $max = 20) { return ['t' => 'lines', 'l' => $l, 'hint' => $hint, 'max' => $max]; };

    $S = [
        'collections' => [
            'posts' => ['label' => 'Insights (Blog)', 'single' => 'Post', 'icon' => 'edit_note', 'dir' => 'insights', 'date' => 'date', 'sub' => ['category', 'author'], 'fields' => [
                'title' => ['t' => 'text', 'l' => 'Title', 'req' => 1, 'max' => 160],
                'excerpt' => ['t' => 'textarea', 'l' => 'Excerpt', 'req' => 1, 'max' => 400, 'rows' => 3, 'hint' => 'Shown on cards and search results.'],
                'body' => ['t' => 'md', 'l' => 'Article body', 'req' => 1, 'max' => 60000],
                'status' => $status, 'slug' => $slug(),
                'category' => ['t' => 'text', 'l' => 'Category', 'req' => 1, 'max' => 60, 'side' => 1, 'list' => ['AI Value', 'AI Adoption', 'AI Strategy', 'Agentic AI & Governance', 'AI Operating Model', 'Engineering Excellence', 'DORA Metrics', 'ROI / Measurement', 'AI Careers & Training', 'Architecture', 'Adoption Playbooks']],
                'tags' => ['t' => 'tags', 'l' => 'Tags', 'max' => 10, 'side' => 1, 'hint' => 'Comma separated.'],
                'author' => ['t' => 'text', 'l' => 'Author', 'req' => 1, 'max' => 80, 'side' => 1], 'role' => ['t' => 'text', 'l' => 'Author role', 'max' => 120, 'side' => 1],
                'date' => ['t' => 'date', 'l' => 'Publish date', 'req' => 1, 'side' => 1],
                'read' => ['t' => 'number', 'l' => 'Read time (min)', 'side' => 1, 'hint' => '0 = calculate automatically.'],
                'icon' => ['t' => 'icon', 'l' => 'Card icon', 'def' => 'article', 'side' => 1, 'hint' => 'Material Symbols name; used when there is no cover image.'],
                'featured' => ['t' => 'checkbox', 'l' => 'Feature this post on the Insights page', 'side' => 1],
                'cover' => ['t' => 'image', 'l' => 'Cover image (optional)', 'side' => 1], 'cover_alt' => ['t' => 'text', 'l' => 'Cover image description', 'max' => 180, 'side' => 1],
                'cover_style' => ['t' => 'select', 'l' => 'Cover type', 'opts' => ['photo', 'graphic'], 'def' => 'photo', 'side' => 1, 'hint' => 'photo: cropped to fit, with the category label on top. graphic: artwork that has its own text (e.g. a LinkedIn article cover) — kept left-aligned, shown in full on the article, no overlay.']]],
            'jobs' => ['label' => 'Job Openings', 'single' => 'Job', 'icon' => 'work', 'dir' => 'careers', 'date' => 'posted', 'sub' => ['dept', 'loc'], 'fields' => [
                'title' => ['t' => 'text', 'l' => 'Job title', 'req' => 1, 'max' => 140],
                'summary' => ['t' => 'textarea', 'l' => 'Short summary', 'req' => 1, 'max' => 500, 'rows' => 3, 'hint' => 'Shown on the careers list.'],
                'about' => ['t' => 'textarea', 'l' => 'About the role', 'req' => 1, 'max' => 3000, 'rows' => 5],
                'resp' => $lines("What you'll do", 'One responsibility per line.') + ['req' => 1], 'req' => $lines('What you bring (requirements)', 'One per line.') + ['req' => 1], 'nice' => $lines('Nice to have'),
                'offer' => $lines('What we offer (optional)', 'One per line. Leave blank to show the standard employee benefits; internships should fill this in.', 12),
                'who' => $lines('Who should join (optional)', 'One per line.', 10), 'why' => $lines('Why join (optional)', 'One per line.', 10),
                'process' => $lines('Hiring process (optional)', 'One step per line as "Step title | description". Leave blank for the standard process.', 8),
                'status' => $status, 'slug' => $slug(),
                'dept' => ['t' => 'text', 'l' => 'Department', 'req' => 1, 'max' => 60, 'side' => 1, 'list' => ['Engineering', 'Advisory & Metrics', 'Architecture', 'Training', 'Delivery', 'Research & Content', 'Brand & Social', 'Training Content', 'Assessment Content', 'Growth & Outreach', 'AI Engineering']],
                'type' => ['t' => 'select', 'l' => 'Employment type', 'opts' => ['Full-time', 'Part-time', 'Contract', 'Internship'], 'def' => 'Full-time', 'side' => 1],
                'loc' => ['t' => 'text', 'l' => 'Location (display)', 'req' => 1, 'max' => 140, 'side' => 1, 'hint' => 'e.g. Pune / Remote (India)'],
                'locs' => ['t' => 'tags', 'l' => 'Location filters', 'max' => 10, 'side' => 1, 'hint' => 'Comma separated. Used by the careers filter.'],
                'exp' => ['t' => 'text', 'l' => 'Experience', 'max' => 40, 'side' => 1], 'stack' => ['t' => 'tags', 'l' => 'Tech & tools', 'max' => 12, 'side' => 1, 'hint' => 'Comma separated.'],
                'posted' => ['t' => 'date', 'l' => 'Posted on', 'req' => 1, 'side' => 1], 'icon' => ['t' => 'icon', 'l' => 'Icon', 'def' => 'work', 'side' => 1]]],
            'cases' => ['label' => 'Case Studies', 'single' => 'Case Study', 'icon' => 'workspace_premium', 'dir' => 'case-studies', 'date' => 'date', 'sub' => ['client', 'metric_value'], 'fields' => [
                'title' => ['t' => 'text', 'l' => 'Title', 'req' => 1, 'max' => 180],
                'challenge' => ['t' => 'textarea', 'l' => 'The challenge', 'req' => 1, 'max' => 700, 'rows' => 3, 'hint' => 'Short paragraph for the card.'],
                'approach' => ['t' => 'textarea', 'l' => 'What we did', 'req' => 1, 'max' => 700, 'rows' => 3, 'hint' => 'Short paragraph for the card.'],
                'metric_value' => ['t' => 'text', 'l' => 'Headline metric', 'req' => 1, 'max' => 40, 'hint' => 'e.g. 40% Faster'],
                'metric_label' => ['t' => 'textarea', 'l' => 'Metric description', 'req' => 1, 'max' => 200, 'rows' => 2],
                'story' => ['t' => 'md', 'l' => 'Full story (detail page)', 'max' => 60000, 'hint' => 'Situation, approach, results.'],
                'status' => $status, 'slug' => $slug(),
                'client' => ['t' => 'text', 'l' => 'Client description', 'req' => 1, 'max' => 120, 'side' => 1, 'hint' => 'e.g. Mid-Size Global Fintech (anonymised).'],
                'badge' => ['t' => 'text', 'l' => 'Industry badge', 'req' => 1, 'max' => 60, 'side' => 1, 'list' => ['BFSI & FinTech', 'Enterprise B2B SaaS', 'Cloud Infrastructure', 'Regulated Industries']],
                'filters' => ['t' => 'tags', 'l' => 'Filter categories', 'max' => 6, 'side' => 1, 'hint' => 'Comma separated; creates the filter buttons.'],
                'meta' => ['t' => 'text', 'l' => 'Scale / compliance note', 'max' => 80, 'side' => 1], 'meta_icon' => ['t' => 'icon', 'l' => 'Note icon', 'def' => 'domain', 'side' => 1],
                'duration' => ['t' => 'text', 'l' => 'Duration / format', 'max' => 60, 'side' => 1], 'date' => ['t' => 'date', 'l' => 'Publish date', 'req' => 1, 'side' => 1],
                'stats' => ['t' => 'tags', 'l' => 'Key stats', 'max' => 8, 'side' => 1, 'hint' => 'One per line as "Label | Value".', 'lines' => 1],
                'cover' => ['t' => 'image', 'l' => 'Cover image (optional)', 'max' => 180, 'side' => 1], 'cover_alt' => ['t' => 'text', 'l' => 'Cover image description', 'max' => 180, 'side' => 1]]],
            'testimonials' => ['label' => 'Testimonials', 'single' => 'Testimonial', 'icon' => 'format_quote', 'dir' => '', 'date' => 'date', 'sub' => ['name', 'company'], 'titleKey' => 'name', 'fields' => [
                'quote' => ['t' => 'textarea', 'l' => 'Quote', 'req' => 1, 'max' => 900, 'rows' => 5],
                'name' => ['t' => 'text', 'l' => 'Person', 'req' => 1, 'max' => 80], 'role' => ['t' => 'text', 'l' => 'Role', 'max' => 120], 'company' => ['t' => 'text', 'l' => 'Company', 'max' => 120, 'hint' => 'Anonymised descriptions are fine, e.g. "Global Fintech".'],
                'result' => ['t' => 'text', 'l' => 'Result highlight (optional)', 'max' => 120, 'hint' => 'e.g. 40% faster PR cycle time'],
                'status' => $status, 'slug' => $slug('Internal id. Leave blank to generate.'),
                'tags' => ['t' => 'tags', 'l' => 'Show on…', 'max' => 12, 'side' => 1, 'hint' => 'Comma separated page tags: home, consulting, training, case-studies, about — or a course / service / case-study slug.'],
                'featured' => ['t' => 'checkbox', 'l' => 'Featured', 'side' => 1], 'order' => ['t' => 'number', 'l' => 'Sort order (low first)', 'side' => 1, 'def' => 10],
                'date' => ['t' => 'date', 'l' => 'Date', 'req' => 1, 'side' => 1], 'image' => ['t' => 'image', 'l' => 'Photo / logo (optional)', 'side' => 1], 'image_alt' => ['t' => 'text', 'l' => 'Photo description', 'max' => 180, 'side' => 1]]],
            'courses' => ['label' => 'Training Courses', 'single' => 'Course', 'icon' => 'school', 'dir' => 'training', 'date' => 'order', 'sub' => ['track', 'duration'], 'fields' => [
                'title' => ['t' => 'text', 'l' => 'Course name', 'req' => 1, 'max' => 120],
                'tagline' => ['t' => 'text', 'l' => 'Tagline', 'req' => 1, 'max' => 200],
                'summary' => ['t' => 'textarea', 'l' => 'Card summary', 'req' => 1, 'max' => 600, 'rows' => 3],
                'overview' => ['t' => 'md', 'l' => 'Course overview (Markdown)', 'max' => 30000],
                'outcomes' => $lines('What learners will be able to do', 'One outcome per line.') + ['req' => 1],
                'competencies' => $lines('Core competencies (shown on the card)', 'Three short lines work best.', 6),
                'modules' => ['t' => 'repeat', 'l' => 'Curriculum modules', 'max' => 16, 'fields' => ['title' => ['t' => 'text', 'l' => 'Module title', 'req' => 1, 'max' => 140], 'duration' => ['t' => 'text', 'l' => 'Duration (e.g. Week 1)', 'max' => 40], 'topics' => ['t' => 'lines', 'l' => 'Topics (one per line)', 'max' => 12]]],
                'tools' => ['t' => 'tags', 'l' => 'Tools & technologies', 'max' => 20, 'hint' => 'Comma separated.'],
                'capstone' => ['t' => 'textarea', 'l' => 'Capstone / final project', 'max' => 1200, 'rows' => 3],
                'prerequisites' => $lines('Prerequisites'),
                'faqs' => $faqs,
                'status' => $status, 'slug' => $slug(),
                'track' => ['t' => 'text', 'l' => 'Track label', 'max' => 30, 'side' => 1, 'hint' => 'e.g. TRACK 01'], 'order' => ['t' => 'number', 'l' => 'Sort order', 'side' => 1, 'def' => 10],
                'icon' => ['t' => 'icon', 'l' => 'Icon', 'def' => 'school', 'side' => 1],
                'image' => ['t' => 'image', 'l' => 'Course card photo (optional)', 'side' => 1], 'image_alt' => ['t' => 'text', 'l' => 'Image description', 'max' => 200, 'side' => 1],
                'duration_label' => ['t' => 'text', 'l' => 'Duration label', 'max' => 60, 'side' => 1, 'hint' => 'e.g. 4-Week Sprint'],
                'duration' => ['t' => 'text', 'l' => 'Duration (table)', 'max' => 40, 'side' => 1, 'hint' => 'e.g. 4 Weeks'],
                'format' => ['t' => 'text', 'l' => 'Format', 'max' => 120, 'side' => 1, 'hint' => 'e.g. Intensive Lab + Production Repos'],
                'audience' => ['t' => 'text', 'l' => 'Target audience', 'max' => 120, 'side' => 1], 'cohort' => ['t' => 'text', 'l' => 'Cohort / delivery note', 'max' => 160, 'side' => 1],
                'key_outcome' => ['t' => 'textarea', 'l' => 'Key outcome (table)', 'max' => 300, 'rows' => 2, 'side' => 1],
                'impact' => ['t' => 'text', 'l' => 'DORA impact (table)', 'max' => 60, 'side' => 1, 'hint' => 'e.g. Lead Time: -60%'],
                'tag' => ['t' => 'text', 'l' => 'Testimonial tag', 'max' => 60, 'side' => 1, 'hint' => 'Testimonials with this tag show on the course page.']]],
            'services' => ['label' => 'Consulting Services', 'single' => 'Service', 'icon' => 'insights', 'dir' => 'consulting', 'date' => 'order', 'sub' => ['track', 'tagline'], 'fields' => [
                'title' => ['t' => 'text', 'l' => 'Service name', 'req' => 1, 'max' => 120],
                'tagline' => ['t' => 'text', 'l' => 'Tagline', 'req' => 1, 'max' => 240],
                'summary' => ['t' => 'textarea', 'l' => 'Card summary', 'req' => 1, 'max' => 600, 'rows' => 3],
                'overview' => ['t' => 'md', 'l' => 'Overview (Markdown)', 'max' => 30000],
                'highlights' => $lines('Highlights (shown on the card)', 'Three short lines work best.', 6),
                'phases' => ['t' => 'repeat', 'l' => 'How the engagement runs (phases / steps)', 'max' => 10, 'fields' => ['kicker' => ['t' => 'text', 'l' => 'Label (e.g. Weeks 1–2)', 'max' => 40], 'title' => ['t' => 'text', 'l' => 'Title', 'req' => 1, 'max' => 120], 'text' => ['t' => 'textarea', 'l' => 'Description', 'max' => 700, 'rows' => 3]]],
                'deliverables' => ['t' => 'repeat', 'l' => 'Deliverables', 'max' => 12, 'fields' => ['title' => ['t' => 'text', 'l' => 'Deliverable', 'req' => 1, 'max' => 120], 'text' => ['t' => 'textarea', 'l' => 'Description', 'max' => 400, 'rows' => 2]]],
                'outcomes' => ['t' => 'repeat', 'l' => 'Typical outcomes', 'max' => 6, 'fields' => ['value' => ['t' => 'text', 'l' => 'Value', 'req' => 1, 'max' => 24], 'label' => ['t' => 'text', 'l' => 'Label', 'max' => 80], 'note' => ['t' => 'text', 'l' => 'Note', 'max' => 80], 'image' => ['t' => 'image', 'l' => 'Outcome tile photo (optional)'], 'image_alt' => ['t' => 'text', 'l' => 'Image description', 'max' => 200]]],
                'ideal_for' => $lines('Ideal for'), 'engagement' => $lines('Engagement model', 'e.g. Duration, team involvement, cadence.'),
                'faqs' => $faqs,
                'status' => $status, 'slug' => $slug(),
                'track' => ['t' => 'text', 'l' => 'Track label', 'max' => 30, 'side' => 1, 'hint' => 'e.g. TRACK 01'], 'order' => ['t' => 'number', 'l' => 'Sort order', 'side' => 1, 'def' => 10],
                'icon' => ['t' => 'icon', 'l' => 'Icon', 'def' => 'insights', 'side' => 1], 'image' => ['t' => 'image', 'l' => 'Detail diagram / image (optional)', 'side' => 1],
                'image_alt' => ['t' => 'text', 'l' => 'Detail image description (alt text)', 'max' => 200, 'side' => 1],
                'card_image' => ['t' => 'image', 'l' => 'Service card photo (optional)', 'side' => 1], 'card_image_alt' => ['t' => 'text', 'l' => 'Service card image description', 'max' => 200, 'side' => 1],
                'tag' => ['t' => 'text', 'l' => 'Testimonial tag', 'max' => 60, 'side' => 1]]],
            'pages' => ['label' => 'Pages', 'single' => 'Page', 'icon' => 'web', 'dir' => '', 'date' => 'title', 'sub' => ['description'], 'fields' => [
                'title' => ['t' => 'text', 'l' => 'Page title', 'req' => 1, 'max' => 160],
                'description' => ['t' => 'textarea', 'l' => 'Meta description (search engines)', 'max' => 300, 'rows' => 2],
                'hero_eyebrow' => ['t' => 'text', 'l' => 'Banner eyebrow', 'max' => 80, 'showIf' => ['kind', 'listing']],
                'hero_title' => ['t' => 'text', 'l' => 'Banner title', 'max' => 200, 'showIf' => ['kind', 'listing']],
                'hero_text' => ['t' => 'textarea', 'l' => 'Banner text', 'max' => 800, 'rows' => 3, 'showIf' => ['kind', 'listing']],
                'hero_image' => ['t' => 'image', 'l' => 'Banner background photo (optional)', 'showIf' => ['kind', 'listing']],
                'hero_image_alt' => ['t' => 'text', 'l' => 'Banner image description', 'max' => 200, 'showIf' => ['kind', 'listing']],
                'sections' => ['t' => 'sections', 'l' => 'Page sections', 'max' => 40, 'types' => $sectionTypes],
                'status' => $status, 'slug' => $slug('URL of the page, e.g. "partners" → /partners/'),
                'nav' => ['t' => 'checkbox', 'l' => 'Show in the header menu', 'side' => 1], 'nav_label' => ['t' => 'text', 'l' => 'Menu label', 'max' => 24, 'side' => 1, 'hint' => 'Defaults to the page title.'],
                'nav_order' => ['t' => 'number', 'l' => 'Menu position (low = first)', 'side' => 1, 'def' => 50]]],
        ],
        'settings' => [
            'site_url' => ['t' => 'url', 'l' => 'Public site URL', 'max' => 120, 'hint' => 'e.g. https://www.example.com — used for canonical links and sitemap.xml.'],
            'tagline' => ['t' => 'textarea', 'l' => 'Footer blurb', 'max' => 400, 'rows' => 2],
            'email' => ['t' => 'text', 'l' => 'Contact email', 'max' => 120], 'phone' => ['t' => 'text', 'l' => 'Phone', 'max' => 40], 'hours' => ['t' => 'text', 'l' => 'Operating hours', 'max' => 80],
            'linkedin' => ['t' => 'url', 'l' => 'LinkedIn URL'],
            'offices' => ['t' => 'repeat', 'l' => 'Offices', 'max' => 8, 'fields' => [
                'tag' => ['t' => 'text', 'l' => 'Region tag (HQ, AMER…)', 'max' => 10], 'country' => ['t' => 'text', 'l' => 'Country / name', 'req' => 1, 'max' => 60], 'role' => ['t' => 'text', 'l' => 'Role (e.g. Central Innovation Lab)', 'max' => 60],
                'address' => ['t' => 'textarea', 'l' => 'Address', 'max' => 200, 'rows' => 2], 'zone' => ['t' => 'text', 'l' => 'Time zone', 'max' => 30], 'icon' => ['t' => 'icon', 'l' => 'Icon', 'def' => 'location_city']]],
        ],
    ];
    /* SEO metadata fields: they change only <title> / meta description / indexing, never the visible page. */
    $seoT = ['t' => 'text', 'l' => 'SEO title (search results)', 'max' => 70, 'side' => 1, 'hint' => 'Optional. Changes only the browser tab / Google title, not the page. 50–60 characters works best.'];
    $seoD = ['t' => 'textarea', 'l' => 'SEO description (search results)', 'max' => 200, 'rows' => 3, 'side' => 1, 'hint' => 'Optional. Changes only the search-result snippet. 120–155 characters works best.'];
    foreach (['posts', 'jobs', 'cases', 'courses', 'services'] as $c) { $S['collections'][$c]['fields']['seo_title'] = $seoT; $S['collections'][$c]['fields']['seo_description'] = $seoD; }
    $S['collections']['pages']['fields']['seo_title'] = $seoT;
    $S['collections']['pages']['fields']['noindex'] = ['t' => 'checkbox', 'l' => 'Hide this page from search engines (noindex)', 'side' => 1, 'hint' => 'Also removes it from sitemap.xml.'];
    $S['settings']['og_image'] = ['t' => 'image', 'l' => 'Default social-share image', 'hint' => 'Used for link previews when a page has no image of its own (1200×630 px works best).'];
    $S['settings']['google_site_verification'] = ['t' => 'text', 'l' => 'Google Search Console verification code', 'max' => 120, 'hint' => 'Only the content value of the meta tag. Optional.'];
    $S['settings']['bing_site_verification'] = ['t' => 'text', 'l' => 'Bing Webmaster verification code', 'max' => 120, 'hint' => 'Optional.'];
    $S['settings']['ga_measurement_id'] = ['t' => 'text', 'l' => 'Google Analytics 4 ID', 'max' => 20, 'hint' => 'e.g. G-XXXXXXXXXX. Leave blank for no analytics (nothing third-party is loaded).'];
    return $S;
}
function tfl_schema() { static $s = null; if ($s === null) $s = tfl_schema_build(); return $s; }
