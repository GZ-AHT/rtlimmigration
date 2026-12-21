<?php

namespace App\Support\Cms;

/**
 * The section types pages are built from (REQ §5 / §21.7, roadmap Q7).
 * Each one matches a Figma section (or a REQ section drawn in the Figma
 * style). The admin editor renders forms from these field definitions and
 * SectionSanitizer enforces them on save, so this file is the single list.
 *
 * Field types: text, textarea, richtext, image, video, link {label, url}, toggle,
 * number, color (#rrggbb or blank), select (options), repeater (fields, max).
 * "Dynamic" sections also pull live records (posts, FAQs, universities…).
 */
class SectionTypes
{
    public const BACKGROUNDS = ['white' => 'White', 'surface' => 'Light grey', 'sand' => 'Sand', 'blush' => 'Blush', 'navy' => 'Navy'];

    /** How wide a section is; blank keeps its design. */
    public const WIDTHS = ['' => 'As designed', 'full' => 'Full width (content reaches the screen edges)', 'container' => 'Container (the whole section is boxed)'];

    public const SPACING = ['default' => 'Normal', 'compact' => 'Compact', 'joined' => 'Joined to the section above', 'none' => 'None'];

    /** @return array<string, array{label: string, icon: string, description: string, dynamic?: string, fields: array<string, array<string, mixed>>}> */
    public static function all(): array
    {
        $heading = [
            'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 80],
            'title' => ['type' => 'textarea', 'label' => 'Heading', 'max' => 160, 'rows' => 2],
            'description' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 400],
        ];
        $link = ['type' => 'link', 'label' => 'Link'];
        $limit = fn (int $default, int $max = 12) => ['type' => 'number', 'label' => 'How many to show', 'min' => 1, 'max' => $max, 'default' => $default];

        // Fields both homepage banner designs share. $cover: the full-width design.
        $banner = fn (bool $cover) => [
            'eyebrow' => $heading['eyebrow'],
            'title' => ['type' => 'textarea', 'label' => 'Heading', 'max' => 120, 'rows' => 2],
            'title_accent' => ['type' => 'textarea', 'label' => $cover ? 'Heading, second line' : 'Heading, second part (shown in the brand colour)', 'max' => 120, 'rows' => 2],
            'description' => $heading['description'],
            'primary' => ['type' => 'link', 'label' => 'Main button'],
            'secondary' => ['type' => 'link', 'label' => 'Second link'],
            'media_type' => ['type' => 'select', 'label' => 'Background', 'options' => ['image' => 'Image', 'video' => 'Video'], 'default' => 'image'],
            'image' => ['type' => 'image', 'label' => $cover ? 'Background image (also shown while a video loads, or if it can’t play)' : 'Photo (also shown while a video loads, or if it can’t play)'],
            'video' => ['type' => 'video', 'label' => 'Video (MP4 or WebM, up to 50 MB; plays muted on a loop)'],
            'overlay' => ['type' => 'select', 'label' => 'Overlay', 'options' => $cover
                ? ['gradient' => 'Dark, fading to the right (as designed)', 'solid' => 'Dark, even', 'brand' => 'Brand colour', 'none' => 'None']
                : ['none' => 'None (as designed)', 'solid' => 'Dark', 'brand' => 'Brand colour'], 'default' => $cover ? 'gradient' : 'none'],
            'overlay_opacity' => ['type' => 'number', 'label' => 'Overlay strength (%)', 'min' => 0, 'max' => 90, 'default' => $cover ? 70 : 30],
            'text_align' => ['type' => 'select', 'label' => 'Text alignment', 'options' => ['left' => 'Left', 'center' => 'Centre'], 'default' => 'left'],
            'height' => ['type' => 'select', 'label' => 'Banner height on desktop (1024px and wider)', 'options' => $cover
                ? ['standard' => 'Standard (as designed)', 'compact' => 'Compact', 'tall' => 'Tall', 'screen' => 'Fill the screen']
                : ['standard' => 'As designed', 'screen' => 'Fill the screen'], 'default' => 'standard'],
            'height_tablet' => ['type' => 'select', 'label' => 'Banner height on tablets (640 to 1023px)', 'options' => ['auto' => 'Fit the content', 'compact' => 'Compact', 'standard' => 'Standard', 'tall' => 'Tall', 'screen' => 'Fill the screen'], 'default' => 'auto'],
            'height_mobile' => ['type' => 'select', 'label' => 'Banner height on phones (under 640px)', 'options' => ['auto' => 'Fit the content', 'compact' => 'Compact', 'standard' => 'Standard', 'tall' => 'Tall', 'screen' => 'Fill the screen'], 'default' => 'auto'],
            'mobile_video' => ['type' => 'toggle', 'label' => 'Play the video on phones too (off: phones show the image, which saves data)', 'default' => false],
            'show_finder' => ['type' => 'toggle', 'label' => 'Show the pathway finder', 'default' => true],
            'finder_tabs' => ['type' => 'repeater', 'label' => 'Pathway finder tabs (a tab without a link searches the Pathways page)', 'max' => 5, 'fields' => [
                'label' => ['type' => 'text', 'label' => 'Tab name', 'max' => 40],
                'url' => ['type' => 'text', 'label' => 'Link (leave blank for the course search)', 'max' => 255],
            ]],
            'finder_help' => ['type' => 'link', 'label' => 'Pathway finder help link'],
        ];

        return [
            // Two homepage banner designs with separate content; the Homepage
            // editor's "Banner design" choice shows one of them.
            'hero' => [
                'label' => 'Hero: classic banner', 'icon' => 'wallpaper', 'description' => 'Design 1: big heading and buttons beside a photo or video. Optional pathway finder and slider.',
                'fields' => [
                    ...$banner(false),
                    'image_caption' => ['type' => 'text', 'label' => 'Photo caption', 'max' => 60],
                    'slides' => ['type' => 'repeater', 'label' => 'Extra slides (turns the hero into a slider)', 'max' => 6, 'fields' => [
                        'image' => ['type' => 'image', 'label' => 'Photo'],
                        'title' => ['type' => 'textarea', 'label' => 'Heading', 'max' => 120, 'rows' => 2],
                        'description' => ['type' => 'textarea', 'label' => 'Text', 'max' => 300],
                    ]],
                    'mobile_media' => ['type' => 'select', 'label' => 'Photo / video on phones', 'options' => ['show' => 'Show under the text', 'hide' => 'Hide'], 'default' => 'show'],
                ],
            ],
            'hero_cover' => [
                'label' => 'Hero: full-width banner', 'icon' => 'panorama', 'description' => 'Design 2: heading and buttons over a full-width photo or video, with the pathway finder along the bottom.',
                'fields' => [
                    ...$banner(true),
                ],
            ],
            'pathways' => [
                'label' => 'Education pathways', 'icon' => 'school', 'description' => 'Cards for study levels or services, each with a photo and link.',
                'fields' => [...$heading, 'link' => $link, 'items' => ['type' => 'repeater', 'label' => 'Cards', 'max' => 6, 'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Photo'],
                    'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 60],
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                    'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 200],
                    'link' => $link,
                ]]],
            ],
            'stats' => [
                'label' => 'Statistics', 'icon' => 'monitoring', 'description' => 'Key figures in a row, or in two rows beside a list of universities.',
                'dynamic' => 'With a university heading and no universities added here: active universities from University Management',
                'fields' => [
                    'uni_eyebrow' => ['type' => 'text', 'label' => 'Universities: small heading', 'max' => 80],
                    'uni_title' => ['type' => 'textarea', 'label' => 'Universities: heading (blank hides the university side)', 'max' => 160, 'rows' => 2],
                    'uni_description' => ['type' => 'textarea', 'label' => 'Universities: introduction', 'max' => 400],
                    'universities' => ['type' => 'repeater', 'label' => 'Universities', 'max' => 8, 'fields' => [
                        'logo' => ['type' => 'image', 'label' => 'Logo'],
                        'name' => ['type' => 'text', 'label' => 'Name', 'max' => 80],
                    ]],
                    'items' => ['type' => 'repeater', 'label' => 'Figures', 'max' => 6, 'fields' => [
                        'value' => ['type' => 'text', 'label' => 'Figure', 'max' => 20],
                        'label' => ['type' => 'text', 'label' => 'Label', 'max' => 60],
                    ]],
                    'note' => ['type' => 'text', 'label' => 'Footnote', 'max' => 120],
                    'link' => $link,
                ],
            ],
            'about' => [
                'label' => 'About with steps', 'icon' => 'groups', 'description' => 'Photo or video with caption, text and numbered steps.',
                'fields' => [
                    'media_type' => ['type' => 'select', 'label' => 'Media type', 'options' => ['image' => 'Image', 'video' => 'Video'], 'default' => 'image'],
                    'image' => ['type' => 'image', 'label' => 'Photo (also shown as video cover / fallback)'],
                    'video' => ['type' => 'video', 'label' => 'Video (MP4 or WebM, up to 50 MB)'],
                    'video_zoom' => ['type' => 'number', 'label' => 'Video zoom (%)', 'min' => 50, 'max' => 200, 'default' => 100, 'hint' => 'Adjust how much the uploaded video is zoomed inside its outer frame (100 = default fit).'],
                    'youtube' => ['type' => 'text', 'label' => 'Or YouTube link (optional; used instead of uploaded video)', 'max' => 255],
                    'video_autoplay' => ['type' => 'toggle', 'label' => 'Autoplay muted video in a loop', 'default' => true],
                    'caption_eyebrow' => ['type' => 'text', 'label' => 'Photo / video caption: small heading', 'max' => 60],
                    'caption' => ['type' => 'text', 'label' => 'Photo / video caption', 'max' => 100],
                    ...$heading,
                    'description' => ['type' => 'textarea', 'label' => 'Text', 'max' => 800, 'rows' => 4],
                    'steps' => ['type' => 'repeater', 'label' => 'Steps', 'max' => 6, 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                        'text' => ['type' => 'text', 'label' => 'Text', 'max' => 140],
                    ]],
                    'link' => $link,
                ],
            ],
            'testimonials' => [
                'label' => 'Student stories', 'icon' => 'format_quote', 'description' => 'Featured student testimonials.', 'dynamic' => 'Testimonials marked featured (all testimonials on the reviews page)',
                'fields' => [...$heading, 'link' => $link, 'limit' => $limit(3, 9), 'all' => ['type' => 'toggle', 'label' => 'Show every testimonial (for the reviews page)', 'default' => false]],
            ],
            'video' => [
                'label' => 'Video counseling', 'icon' => 'videocam', 'description' => 'Invitation to a video consultation, with a video-call window (photo or video). The button opens the consultation form.',
                'fields' => [
                    ...$heading,
                    'title' => ['type' => 'textarea', 'label' => 'Heading', 'max' => 120, 'rows' => 3],
                    'button' => ['type' => 'text', 'label' => 'Button text', 'max' => 40],
                    'detail' => ['type' => 'text', 'label' => 'Small print under the button', 'max' => 120],
                    'call_style' => ['type' => 'select', 'label' => 'Video window style', 'options' => ['meeting' => 'Video call (Google Meet / Zoom style)', 'simple' => 'Simple (as in the Figma design)'], 'default' => 'meeting'],
                    'media_type' => ['type' => 'select', 'label' => 'In the video window', 'options' => ['image' => 'Image', 'video' => 'Video'], 'default' => 'image'],
                    'image' => ['type' => 'image', 'label' => 'Adviser photo (also shown while a video loads, or if it can’t play)'],
                    'video' => ['type' => 'video', 'label' => 'Adviser video (MP4 or WebM; plays muted on a loop)'],
                    'mobile_video' => ['type' => 'toggle', 'label' => 'Play the video on phones too (off: phones show the photo)', 'default' => false],
                    'adviser_name' => ['type' => 'text', 'label' => 'Name on the adviser’s video', 'max' => 40],
                    'self_image' => ['type' => 'image', 'label' => '“You” tile photo (optional; blank shows a letter)'],
                    'show_timer' => ['type' => 'toggle', 'label' => 'Show a running call timer (video call style)', 'default' => true],
                    'room_label' => ['type' => 'text', 'label' => 'Video window label', 'max' => 60],
                    'reassurance' => ['type' => 'text', 'label' => 'Line under the video window', 'max' => 120],
                    'steps' => ['type' => 'repeater', 'label' => 'Steps', 'max' => 3, 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                        'text' => ['type' => 'text', 'label' => 'Text', 'max' => 120],
                    ]],
                ],
            ],
            'video_player' => [
                'label' => 'Video', 'icon' => 'play_circle', 'description' => 'A video the visitor plays: a YouTube link or an uploaded file. Hidden until one is added.',
                'fields' => [
                    ...$heading,
                    'youtube' => ['type' => 'text', 'label' => 'YouTube link (used instead of the uploaded video)', 'max' => 255],
                    'video' => ['type' => 'video', 'label' => 'Or upload a video (MP4 or WebM)'],
                    'image' => ['type' => 'image', 'label' => 'Cover photo (optional; YouTube’s own picture is used if blank)'],
                ],
            ],
            'blog' => [
                'label' => 'Latest articles', 'icon' => 'article', 'description' => 'Newest blog posts (featured first).', 'dynamic' => 'Published blog posts',
                'fields' => [
                    ...$heading,
                    'link' => $link,
                    'limit' => $limit(3, 9),
                    'category' => ['type' => 'text', 'label' => 'Only this category (its slug, e.g. study-destinations; blank for all)', 'max' => 120],
                    'all' => ['type' => 'toggle', 'label' => 'Full blog listing with categories, search and pages (for the blog page)', 'default' => false],
                    'excerpt_limit' => ['type' => 'number', 'label' => 'Card description length (characters)', 'min' => 30, 'max' => 400, 'default' => 105, 'hint' => 'How many characters of each post excerpt to display on the blog cards.'],
                    'featured_excerpt_limit' => ['type' => 'number', 'label' => 'Full listing: featured description length (characters)', 'min' => 40, 'max' => 500, 'default' => 145],
                    'featured_label' => ['type' => 'text', 'label' => 'Full listing: label on the featured article', 'max' => 40],
                    'featured_note' => ['type' => 'text', 'label' => 'Full listing: small print on the featured article', 'max' => 140],
                    'featured_button' => ['type' => 'text', 'label' => 'Full listing: featured article button', 'max' => 40],
                ],
            ],
            'pathway_posts' => [
                'label' => 'Pathways page', 'icon' => 'signpost', 'description' => 'Banner with a background photo, plus the pathway articles. The homepage finder sends people here.', 'dynamic' => 'Pathway articles (filtered by the finder)',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 80],
                    'title' => ['type' => 'text', 'label' => 'Banner title (shown when no category is chosen)', 'max' => 120],
                    'description' => ['type' => 'textarea', 'label' => 'Banner text', 'max' => 300, 'rows' => 3],
                    'image' => ['type' => 'image', 'label' => 'Banner background photo'],
                    'overlay_opacity' => ['type' => 'number', 'label' => 'Darkness over the photo (0-90)', 'min' => 0, 'max' => 90, 'default' => 55],
                    'empty_text' => ['type' => 'text', 'label' => 'Text when nothing matches', 'max' => 160],
                ],
            ],
            'faq' => [
                'label' => 'FAQs', 'icon' => 'help', 'description' => 'Questions by category with expanding answers.', 'dynamic' => 'FAQs marked "show on homepage" (all FAQs on the FAQ page)',
                'fields' => [...$heading, 'all' => ['type' => 'toggle', 'label' => 'Show every FAQ (for the FAQ page), with search', 'default' => false]],
            ],
            'universities' => [
                'label' => 'Universities', 'icon' => 'account_balance', 'description' => 'Featured partner universities.', 'dynamic' => 'Featured, active universities',
                'fields' => [...$heading, 'link' => $link, 'limit' => $limit(6, 12), 'all' => ['type' => 'toggle', 'label' => 'Searchable list of every university with country and study-level filters (the pathway finder results)', 'default' => false]],
            ],
            'countries' => [
                'label' => 'Popular countries', 'icon' => 'public', 'description' => 'Study destinations with university counts.', 'dynamic' => 'Destination countries',
                'fields' => [...$heading, 'limit' => $limit(8, 16)],
            ],
            'country_slider' => [
                'label' => 'Country slider (infinite)', 'icon' => 'flag', 'description' => 'Infinite looping slider of country names and flag/destination images (add on homepage or any page).',
                'fields' => [
                    ...$heading,
                    'direction' => ['type' => 'select', 'label' => 'Scroll direction', 'options' => ['left' => 'Right to left', 'right' => 'Left to right'], 'default' => 'left'],
                    'speed' => ['type' => 'number', 'label' => 'Scroll speed (1 slow, 10 fast)', 'min' => 1, 'max' => 10, 'default' => 4],
                    'pause_on_hover' => ['type' => 'toggle', 'label' => 'Pause sliding on hover', 'default' => true],
                    'items' => ['type' => 'repeater', 'label' => 'Countries', 'max' => 30, 'fields' => [
                        'image' => ['type' => 'image', 'label' => 'Flag / country image'],
                        'name' => ['type' => 'text', 'label' => 'Country name', 'max' => 60],
                        'url' => ['type' => 'text', 'label' => 'Link (optional, e.g. /universities)', 'max' => 255],
                    ]],
                ],
            ],
            'courses' => [
                'label' => 'Featured courses', 'icon' => 'menu_book', 'description' => 'Courses marked featured.', 'dynamic' => 'Featured, active courses',
                'fields' => [...$heading, 'link' => $link, 'limit' => $limit(6, 12)],
            ],
            'logos' => [
                'label' => 'Partner logos', 'icon' => 'handshake', 'description' => 'A row of partner or university logos.',
                'fields' => [...$heading, 'items' => ['type' => 'repeater', 'label' => 'Logos', 'max' => 24, 'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Logo'],
                    'name' => ['type' => 'text', 'label' => 'Name', 'max' => 80],
                    'url' => ['type' => 'text', 'label' => 'Link (optional)', 'max' => 255],
                ]]],
            ],
            'text_band' => [
                'label' => 'Scrolling text band', 'icon' => 'text_rotation_none', 'description' => 'Rows of very large words that slide sideways as visitors scroll, each row in its own direction. Solid and outlined words can alternate.',
                'fields' => [
                    'rows' => ['type' => 'repeater', 'label' => 'Rows (two or three look best)', 'max' => 4, 'fields' => [
                        'words' => ['type' => 'textarea', 'label' => 'Words or short phrases, one per line', 'max' => 300, 'rows' => 3],
                        'style' => ['type' => 'select', 'label' => 'Lettering', 'options' => ['alternate' => 'Solid and outlined, alternating', 'alternate_outline' => 'Outlined and solid, alternating', 'solid' => 'All solid', 'outline' => 'All outlined'], 'default' => 'alternate'],
                        'direction' => ['type' => 'select', 'label' => 'Moves while scrolling down', 'options' => ['left_to_right' => 'Left to right', 'right_to_left' => 'Right to left'], 'default' => 'right_to_left'],
                    ]],
                    'single_text' => ['type' => 'text', 'label' => 'Single text (when filled, only this line scrolls and the rows above are ignored)', 'max' => 120],
                    'motion' => ['type' => 'select', 'label' => 'Animation', 'options' => ['scroll' => 'Moves as visitors scroll', 'auto' => 'Moves by itself, continuously', 'none' => 'Still (no movement)'], 'default' => 'scroll'],
                    'speed' => ['type' => 'number', 'label' => 'Animation speed (1 slow, 10 fast)', 'min' => 1, 'max' => 10, 'default' => 4],
                    'direction' => ['type' => 'select', 'label' => 'Direction', 'options' => ['rows' => 'As set on each row', 'right_to_left' => 'All right to left', 'left_to_right' => 'All left to right'], 'default' => 'rows'],
                    'text_transform' => ['type' => 'select', 'label' => 'Letter case', 'options' => ['uppercase' => 'UPPERCASE', 'lowercase' => 'lowercase', 'capitalize' => 'Capitalise Each Word', 'none' => 'As typed'], 'default' => 'uppercase'],
                    'font_size' => ['type' => 'number', 'label' => 'Font size on desktop (px)', 'min' => 20, 'max' => 240, 'default' => 120],
                    'font_size_mobile' => ['type' => 'number', 'label' => 'Font size on phones (px)', 'min' => 16, 'max' => 120, 'default' => 56],
                    'text_color' => ['type' => 'color', 'label' => 'Text colour'],
                    'dot_color' => ['type' => 'color', 'label' => 'Colour of the dots between words'],
                    'background_color' => ['type' => 'color', 'label' => 'Background colour (replaces the section background)'],
                    'background_image' => ['type' => 'image', 'label' => 'Background image'],
                    'overlay_color' => ['type' => 'color', 'label' => 'Overlay colour (over the background)'],
                    'overlay_opacity' => ['type' => 'number', 'label' => 'Overlay strength (%)', 'min' => 0, 'max' => 100, 'default' => 50],
                    'glass' => ['type' => 'toggle', 'label' => 'Glass effect over the whole section (shows best over a background image or colour)', 'default' => false],
                    'glass_blur' => ['type' => 'number', 'label' => 'Glass blur (px)', 'min' => 0, 'max' => 40, 'default' => 12],
                    'glass_opacity' => ['type' => 'number', 'label' => 'Glass whiteness (%)', 'min' => 0, 'max' => 90, 'default' => 20],
                ],
            ],
            'partner' => [
                'label' => 'Partner invitation', 'icon' => 'handshake', 'description' => 'Photo beside a short invitation to partner with you, with key points and a button.',
                'fields' => [
                    ...$heading,
                    'image' => ['type' => 'image', 'label' => 'Photo'],
                    'benefits' => ['type' => 'repeater', 'label' => 'Key points', 'max' => 6, 'fields' => [
                        'text' => ['type' => 'text', 'label' => 'Point', 'max' => 80],
                    ]],
                    'button' => ['type' => 'link', 'label' => 'Button'],
                ],
            ],
            'newsletter' => [
                'label' => 'Newsletter', 'icon' => 'mark_email_read', 'description' => 'Email sign-up box.',
                'fields' => [...$heading, 'button' => ['type' => 'text', 'label' => 'Button text', 'max' => 30], 'note' => ['type' => 'textarea', 'label' => 'Small print under the form', 'max' => 200, 'rows' => 2]],
            ],
            'contact' => [
                'label' => 'Consultation form', 'icon' => 'contact_mail', 'description' => 'The enquiry form; every submission becomes a lead.',
                'fields' => [
                    ...$heading,
                    'aside_eyebrow' => ['type' => 'text', 'label' => 'Side panel: small heading', 'max' => 60],
                    'aside_title' => ['type' => 'textarea', 'label' => 'Side panel: heading', 'max' => 120, 'rows' => 2],
                    'steps' => ['type' => 'repeater', 'label' => 'Side panel: what happens next', 'max' => 4, 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                        'text' => ['type' => 'text', 'label' => 'Text', 'max' => 140],
                    ]],
                    'note_title' => ['type' => 'text', 'label' => 'Side panel: closing heading', 'max' => 80],
                    'note_text' => ['type' => 'text', 'label' => 'Side panel: closing text', 'max' => 200],
                    'show_details' => ['type' => 'toggle', 'label' => 'Show phone, email and address in the side panel', 'default' => true],
                ],
            ],
            'partner_form' => [
                'label' => 'Partner application form', 'icon' => 'badge', 'description' => 'Form for agents and institutions to apply as partners, with a sidebar (benefits, contact, tips).',
                'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Form heading', 'max' => 80],
                    'description' => ['type' => 'textarea', 'label' => 'Form introduction', 'max' => 300],
                    'aside_eyebrow' => ['type' => 'text', 'label' => 'Dark panel: small heading', 'max' => 60],
                    'aside_title' => ['type' => 'textarea', 'label' => 'Dark panel: heading', 'max' => 120, 'rows' => 2],
                    'benefits' => ['type' => 'repeater', 'label' => 'Dark panel: benefits', 'max' => 6, 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                        'text' => ['type' => 'text', 'label' => 'Text', 'max' => 160],
                    ]],
                    'question_title' => ['type' => 'text', 'label' => 'Contact box: heading (email and phone come from Site settings)', 'max' => 80],
                    'question_text' => ['type' => 'textarea', 'label' => 'Contact box: text', 'max' => 200],
                    'tips_title' => ['type' => 'text', 'label' => 'Tips: small heading', 'max' => 60],
                    'tips' => ['type' => 'repeater', 'label' => 'Tips', 'max' => 6, 'fields' => [
                        'text' => ['type' => 'text', 'label' => 'Tip', 'max' => 120],
                    ]],
                    'submit_note' => ['type' => 'text', 'label' => 'Small print beside the submit button', 'max' => 120],
                ],
            ],
            'steps' => [
                'label' => 'Numbered steps', 'icon' => 'format_list_numbered', 'description' => 'A row of numbered steps, e.g. "What happens next".',
                'fields' => [...$heading, 'items' => ['type' => 'repeater', 'label' => 'Steps', 'max' => 6, 'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                    'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 200],
                ]]],
            ],
            'skill_search' => [
                'label' => 'Skill migration search', 'icon' => 'travel_explore', 'description' => 'Search box where visitors pick a destination and start its skill migration assessment.', 'dynamic' => 'Published country assessments',
                'fields' => [
                    ...$heading,
                    'placeholder' => ['type' => 'text', 'label' => 'Search box text', 'max' => 80],
                    'button' => ['type' => 'text', 'label' => 'Button text', 'max' => 40],
                    'link' => ['type' => 'link', 'label' => 'Link under the search (e.g. all countries)'],
                ],
            ],
            'page_intro' => [
                'label' => 'Simple page header', 'icon' => 'short_text', 'description' => 'Breadcrumb, large heading and introduction, with an optional background image, custom colour and note on the right.',
                'fields' => [
                    ...$heading,
                    'parent' => ['type' => 'link', 'label' => 'Breadcrumb: page above this one (optional, e.g. Partners)'],
                    'aside' => ['type' => 'link', 'label' => 'Note on the right (with optional link)'],
                    'aside_eyebrow' => ['type' => 'text', 'label' => 'Or a panel on the right: small heading', 'max' => 60],
                    'aside_title' => ['type' => 'textarea', 'label' => 'Panel on the right: heading', 'max' => 120, 'rows' => 2],
                    'aside_text' => ['type' => 'textarea', 'label' => 'Panel on the right: text', 'max' => 240],
                    'image' => ['type' => 'image', 'label' => 'Banner background image (optional; keeps the SVG animation over it)'],
                    'overlay' => ['type' => 'select', 'label' => 'Image overlay', 'options' => ['gradient' => 'Dark, fading to the right (white text)', 'solid' => 'Dark, even (white text)', 'brand' => 'Brand colour (white text)', 'section' => 'Section background colour tint', 'light' => 'Light frosted wash (dark text)', 'none' => 'None'], 'default' => 'gradient'],
                    'overlay_opacity' => ['type' => 'number', 'label' => 'Overlay strength (%)', 'min' => 0, 'max' => 90, 'default' => 65],
                    'text_tone' => ['type' => 'select', 'label' => 'Text colour (with background image)', 'options' => ['auto' => 'Automatic (from overlay & colour)', 'light' => 'White', 'dark' => 'Dark'], 'default' => 'auto'],
                    'show_animation' => ['type' => 'toggle', 'label' => 'Show the SVG flight-path animation', 'default' => true],
                ],
            ],
            'page_hero' => [
                'label' => 'Page header', 'icon' => 'title', 'description' => 'Breadcrumb, big heading, text, button and a photo with a coloured panel (About page style).',
                'fields' => [
                    ...$heading,
                    'button' => ['type' => 'link', 'label' => 'Button'],
                    'footnote' => ['type' => 'link', 'label' => 'Second button / small print (add a link to show as a button)'],
                    'image' => ['type' => 'image', 'label' => 'Photo (optional)'],
                    'show_animation' => ['type' => 'toggle', 'label' => 'Show the SVG flight-path animation', 'default' => true],
                ],
            ],
            'story' => [
                'label' => 'Story with list', 'icon' => 'auto_stories', 'description' => 'Heading and paragraphs beside a numbered list (About page "Our story").',
                'fields' => [
                    ...$heading,
                    'description' => ['type' => 'textarea', 'label' => 'First paragraph', 'max' => 600, 'rows' => 3],
                    'text' => ['type' => 'textarea', 'label' => 'Second paragraph', 'max' => 600, 'rows' => 3],
                    'list_title' => ['type' => 'text', 'label' => 'List heading', 'max' => 80],
                    'items' => ['type' => 'repeater', 'label' => 'List', 'max' => 8, 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                        'text' => ['type' => 'text', 'label' => 'Text', 'max' => 160],
                    ]],
                ],
            ],
            'mission' => [
                'label' => 'Two panels', 'icon' => 'splitscreen', 'description' => 'Two large panels side by side (mission and vision), with a row of values underneath.',
                'fields' => [
                    'eyebrow' => $heading['eyebrow'],
                    'title' => $heading['title'],
                    'cards' => ['type' => 'repeater', 'label' => 'Panels', 'max' => 2, 'fields' => [
                        'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 60],
                        'title' => ['type' => 'textarea', 'label' => 'Heading', 'max' => 80, 'rows' => 2],
                        'text' => ['type' => 'textarea', 'label' => 'First paragraph', 'max' => 400],
                        'text2' => ['type' => 'textarea', 'label' => 'Second paragraph', 'max' => 400],
                    ]],
                    'values' => ['type' => 'repeater', 'label' => 'Values', 'max' => 6, 'fields' => [
                        'label' => ['type' => 'text', 'label' => 'Value', 'max' => 40],
                    ]],
                ],
            ],
            'features' => [
                'label' => 'Numbered cards', 'icon' => 'view_module', 'description' => 'A grid of numbered cards (credentials, benefits, reasons to choose you).',
                'fields' => [...$heading, 'items' => ['type' => 'repeater', 'label' => 'Cards', 'max' => 9, 'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                    'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 220],
                ]]],
            ],
            'gallery' => [
                'label' => 'Gallery', 'icon' => 'photo_library', 'description' => 'Tall image cards with captions (success stories, certificates).',
                'fields' => [...$heading, 'items' => ['type' => 'repeater', 'label' => 'Images', 'max' => 12, 'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Image'],
                    'caption' => ['type' => 'text', 'label' => 'Caption', 'max' => 80],
                ]]],
            ],
            'success_stories' => [
                'label' => 'Success stories showcase', 'icon' => 'workspace_premium', 'description' => 'Filterable visa success story cards with category tabs, infinite loop carousel and visa details (homepage or any page).',
                'fields' => [
                    ...$heading,
                    'show_filters' => ['type' => 'toggle', 'label' => 'Show category filter tabs (auto-built from card categories)', 'default' => true],
                    'infinite_loop' => ['type' => 'toggle', 'label' => 'Infinite auto-scroll loop', 'default' => true],
                    'speed' => ['type' => 'number', 'label' => 'Scroll speed (1 slow, 10 fast)', 'min' => 1, 'max' => 10, 'default' => 4],
                    'pause_on_hover' => ['type' => 'toggle', 'label' => 'Pause sliding when visitors hover over cards', 'default' => true],
                    'items' => ['type' => 'repeater', 'label' => 'Success stories', 'max' => 24, 'fields' => [
                        'image' => ['type' => 'image', 'label' => 'Poster / Photo'],
                        'category' => ['type' => 'text', 'label' => 'Filter tab (e.g. Canada, Australia, UK, Family Visa)', 'max' => 40],
                        'visa_type' => ['type' => 'text', 'label' => 'Visa / category line (e.g. Higher Study, Schooling Visa)', 'max' => 60],
                        'qualification' => ['type' => 'text', 'label' => 'Degree / note line (e.g. Master, No IELTS)', 'max' => 80],
                        'location' => ['type' => 'text', 'label' => 'City / destination (e.g. Toronto, London)', 'max' => 60],
                    ]],
                ],
            ],
            'message' => [
                'label' => 'Message with portrait', 'icon' => 'record_voice_over', 'description' => 'Portrait beside a message, highlight line and button (leadership message).',
                'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Portrait'],
                    ...$heading,
                    'description' => ['type' => 'textarea', 'label' => 'First paragraph', 'max' => 600, 'rows' => 3],
                    'text' => ['type' => 'textarea', 'label' => 'Second paragraph', 'max' => 600, 'rows' => 3],
                    'highlight' => ['type' => 'text', 'label' => 'Highlight line', 'max' => 80],
                    'detail' => ['type' => 'text', 'label' => 'Small print', 'max' => 140],
                    'button' => ['type' => 'link', 'label' => 'Button'],
                ],
            ],
            'contact_hero' => [
                'label' => 'Page header with contact cards', 'icon' => 'contact_phone', 'description' => 'Breadcrumb, two-tone heading, photo with caption and call / email / WhatsApp cards (Contact page).',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 80],
                    'title' => ['type' => 'textarea', 'label' => 'Heading', 'max' => 120, 'rows' => 2],
                    'title_accent' => ['type' => 'textarea', 'label' => 'Heading, second part (shown in the brand colour)', 'max' => 120, 'rows' => 2],
                    'description' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 400],
                    'tags' => ['type' => 'text', 'label' => 'Topics line (e.g. STUDY ABROAD / VISA GUIDANCE)', 'max' => 120],
                    'image' => ['type' => 'image', 'label' => 'Photo'],
                    'image_caption' => ['type' => 'link', 'label' => 'Photo caption (with optional link)'],
                    'cards' => ['type' => 'repeater', 'label' => 'Contact cards', 'max' => 3, 'fields' => [
                        'kind' => ['type' => 'select', 'label' => 'Type', 'options' => ['phone' => 'Phone (from Site settings)', 'email' => 'Email (from Site settings)', 'whatsapp' => 'WhatsApp (from Site settings)', 'link' => 'Other link'], 'default' => 'phone'],
                        'label' => ['type' => 'text', 'label' => 'Small heading', 'max' => 40],
                        'title' => ['type' => 'text', 'label' => 'Title (blank shows the phone number or email)', 'max' => 80],
                        'text' => ['type' => 'text', 'label' => 'Text', 'max' => 140],
                        'link_label' => ['type' => 'text', 'label' => 'Link text', 'max' => 40],
                        'url' => ['type' => 'text', 'label' => 'Link (only for "Other link")', 'max' => 255],
                    ]],
                    'show_animation' => ['type' => 'toggle', 'label' => 'Show the SVG flight-path animation', 'default' => true],
                ],
            ],
            'visit' => [
                'label' => 'Visit us with map', 'icon' => 'map', 'description' => 'Office address with a map, a Google Maps link and tips for the visit.',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 80],
                    'title' => ['type' => 'textarea', 'label' => 'Heading', 'max' => 120, 'rows' => 2],
                    'address' => ['type' => 'text', 'label' => 'Address (blank uses Site settings → General)', 'max' => 200],
                    'note' => ['type' => 'text', 'label' => 'Text under the address', 'max' => 200],
                    'latitude' => ['type' => 'text', 'label' => 'Map latitude (e.g. 23.7806)', 'max' => 20],
                    'longitude' => ['type' => 'text', 'label' => 'Map longitude (e.g. 90.4167)', 'max' => 20],
                    'map_embed' => ['type' => 'textarea', 'sanitize' => 'map_embed', 'label' => 'Or Google Maps embed iframe / URL (optional)', 'max' => 1500, 'rows' => 3, 'hint' => 'Paste the <iframe> code from Google Maps → Share → Embed a map, or its https:// embed URL. Leave blank to use latitude/longitude or Maps API key above.'],
                    'map_link' => ['type' => 'link', 'label' => 'Map button (blank link searches Google Maps for the address)'],
                    'tips_title' => ['type' => 'text', 'label' => 'Tips heading', 'max' => 80],
                    'tips' => ['type' => 'repeater', 'label' => 'Tips', 'max' => 4, 'fields' => [
                        'text' => ['type' => 'text', 'label' => 'Tip', 'max' => 120],
                    ]],
                    'tips_note' => ['type' => 'text', 'label' => 'Small print under the tips', 'max' => 160],
                ],
            ],
            'cta' => [
                'label' => 'Call to action', 'icon' => 'campaign', 'description' => 'A band with a heading and button.',
                'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 120],
                    'description' => ['type' => 'text', 'label' => 'Text', 'max' => 200],
                    'button' => ['type' => 'link', 'label' => 'Button'],
                    'style' => ['type' => 'select', 'label' => 'Style', 'options' => ['red' => 'Red band', 'light' => 'Light, with a red button'], 'default' => 'red'],
                ],
            ],
            'image_text' => [
                'label' => 'Image and text', 'icon' => 'view_agenda', 'description' => 'Photo beside formatted text and optional two-column icon highlights.',
                'fields' => [
                    'eyebrow' => $heading['eyebrow'],
                    'title' => $heading['title'],
                    'title_accent' => ['type' => 'text', 'label' => 'Heading accent part (shown in the brand colour)', 'max' => 80],
                    'content' => ['type' => 'richtext', 'label' => 'Text (bullet lists automatically turn into a 2-column icon grid unless highlights are added below)'],
                    'highlights' => ['type' => 'repeater', 'label' => 'Highlights (optional 2-column icon grid)', 'max' => 12, 'fields' => [
                        'icon' => ['type' => 'select', 'label' => 'Icon', 'options' => [
                            'school' => 'Graduation cap (Education)',
                            'public' => 'Globe (Destinations)',
                            'description' => 'Document (Admissions / Offers)',
                            'volunteer_activism' => 'Scholarship / Care',
                            'layers' => 'Document stack (Visa files)',
                            'groups' => 'People (Interviews & coaching)',
                            'verified' => 'Verified badge',
                            'work' => 'Briefcase (Work & careers)',
                            'flight_takeoff' => 'Travel / Departure',
                            'support_agent' => 'Adviser support',
                            'check_circle' => 'Checkmark',
                        ], 'default' => 'school'],
                        'text' => ['type' => 'text', 'label' => 'Highlight text', 'max' => 140],
                    ]],
                    'image' => ['type' => 'image', 'label' => 'Photo'],
                    'image_side' => ['type' => 'select', 'label' => 'Photo side', 'options' => ['left' => 'Left', 'right' => 'Right'], 'default' => 'left'],
                    'image_ratio' => ['type' => 'select', 'label' => 'Photo aspect ratio', 'options' => [
                        'auto' => 'Natural ratio (no cropping)',
                        '16/10' => 'Landscape wide (16:10)',
                        '3/2' => 'Landscape classic (3:2)',
                        '4/3' => 'Standard (4:3)',
                        'square' => 'Square (1:1)',
                        '588/496' => 'Editorial frame (588:496)',
                    ], 'default' => 'auto'],
                    'link' => $link,
                    'link_style' => ['type' => 'select', 'label' => 'Link style', 'options' => ['button' => 'Pill button (red)', 'link' => 'Text arrow link'], 'default' => 'button'],
                ],
            ],
            'rich_text' => [
                'label' => 'Text', 'icon' => 'notes', 'description' => 'Formatted text: headings, lists, links, images.',
                'fields' => ['content' => ['type' => 'richtext', 'label' => 'Text']],
            ],
        ];
    }

    /**
     * Media ids used by these sections, found by field type (image, video)
     * rather than field name, so fields like "self_image" count too.
     *
     * @param  array<int, mixed>  $sections
     * @return list<int>
     */
    public static function mediaIds(array $sections): array
    {
        $ids = [];
        $walk = function (array $fields, array $data) use (&$walk, &$ids): void {
            foreach ($fields as $key => $field) {
                $value = $data[$key] ?? null;

                if (in_array($field['type'], ['image', 'video'], true) && is_numeric($value)) {
                    $ids[] = (int) $value;
                } elseif ($field['type'] === 'repeater' && is_array($value)) {
                    foreach ($value as $item) {
                        if (is_array($item)) {
                            $walk($field['fields'], $item);
                        }
                    }
                }
            }
        };

        foreach ($sections as $section) {
            $type = is_array($section) && is_string($section['type'] ?? null) ? self::get($section['type']) : null;

            if ($type !== null && is_array($section['data'] ?? null)) {
                $walk($type['fields'], $section['data']);
            }

            if (is_array($section['settings'] ?? null) && is_numeric($section['settings']['bg_image'] ?? null)) {
                $ids[] = (int) $section['settings']['bg_image'];
            }
        }

        return array_values(array_unique($ids));
    }

    /** @return array<string, mixed>|null */
    public static function get(string $type): ?array
    {
        return self::all()[$type] ?? null;
    }

    /**
     * Defaults for a new section of this type.
     *
     * @return array<string, mixed>
     */
    public static function defaults(string $type): array
    {
        $data = [];

        foreach (self::get($type)['fields'] ?? [] as $key => $field) {
            $data[$key] = match ($field['type']) {
                'toggle' => (bool) ($field['default'] ?? false),
                'number' => (int) ($field['default'] ?? 0),
                'select' => (string) ($field['default'] ?? array_key_first($field['options'])),
                'repeater' => [],
                'link' => ['label' => '', 'url' => ''],
                'image', 'video' => null,
                default => '',
            };
        }

        return $data;
    }
}
