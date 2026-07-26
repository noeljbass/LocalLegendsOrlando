<?php
require_once __DIR__ . '/../config.php';
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return SITE_URL . '/' . ltrim($path, '/'); }
function normalize_article_text(?string $text): string {
    return str_replace(['\\r\\n', '\\n', '\\r'], ["\n", "\n", "\n"], (string) $text);
}
function excerpt(string $text, int $length = 145): string { return mb_strimwidth(trim(strip_tags(normalize_article_text($text))), 0, $length, '…'); }
function render_article_content(?string $content): string {
    $content = trim(normalize_article_text($content));
    if ($content === '') return '';
    if ($content !== strip_tags($content)) return $content;
    $paragraphs = preg_split('/\n\s*\n/', $content) ?: [];
    return implode('', array_map(fn($paragraph) => '<p>' . e(trim($paragraph)) . '</p>', array_filter($paragraphs, fn($paragraph) => trim($paragraph) !== '')));
}
function article_columns(): array {
    static $columns = null;
    if ($columns === null) {
        try { $columns = array_column(db()->query('SHOW COLUMNS FROM articles')->fetchAll(), 'Field'); }
        catch (Throwable $exception) { $columns = []; }
    }
    return $columns;
}
function optional_article_column(string $column, string $alias = ''): string {
    return in_array($column, article_columns(), true) ? ', a.' . $column . ($alias ? ' AS ' . $alias : '') : ', NULL AS ' . ($alias ?: $column);
}
function article_profile_select_sql(): string {
    return in_array('profile_image_id', article_columns(), true) ? ', pm.file_name AS profile_image' : ', NULL AS profile_image';
}
function article_profile_join_sql(): string {
    return in_array('profile_image_id', article_columns(), true) ? ' LEFT JOIN media_uploads pm ON pm.id=a.profile_image_id' : '';
}
function article_public_type_select_sql(): string {
    if (in_array('public_type', article_columns(), true)) return ', a.public_type';
    return in_array('profile_type', article_columns(), true) ? ", CASE WHEN a.profile_type = 'author' THEN 'article' ELSE 'story' END AS public_type" : ", 'story' AS public_type";
}
function article_public_path(array $article): string {
    $type = ($article['public_type'] ?? '') === 'article' ? 'article' : 'story';
    return $type . '/' . ($article['slug'] ?? '') . '/';
}
function article_public_url(array $article): string { return url(article_public_path($article)); }
function featured_badge_logo_url(): string {
    // Upload the final single-color, slightly transparent badge logo file here.
    return url('assets/images/featured-on-local-legends-orlando.png');
}

function article_badge_slug(string $slug): string {
    $slug = str_replace(["'", "’", "‘", "`"], '', $slug);
    return strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $slug), '-'));
}

function article_public_tracked_badge_url(array $article): string {
    $slug = article_badge_slug((string) ($article['slug'] ?? ''));
    if ($slug === '') return '';
    $publicUrl = article_public_url(['slug' => $slug, 'public_type' => $article['public_type'] ?? 'story']);
    $separator = str_contains($publicUrl, '?') ? '&' : '?';
    return $publicUrl . $separator . http_build_query([
        'utm_source' => 'featured_business_website',
        'utm_medium' => 'referral',
        'utm_campaign' => 'featured_on_badge',
        'utm_content' => $slug,
    ], '', '&', PHP_QUERY_RFC3986);
}

function featured_badge_embed_html(array $article): string {
    $trackedUrl = article_public_tracked_badge_url($article);
    if ($trackedUrl === '') return '';
    return '<div style="text-align:center;">' . "\n"
        . '    <div style="margin-bottom:8px; font-size:14px; line-height:1.4;">' . "\n"
        . '        Featured on' . "\n"
        . '    </div>' . "\n\n"
        . '    <a href="' . e($trackedUrl) . '" target="_blank" rel="noopener noreferrer" aria-label="Read our feature on Local Legends Orlando">' . "\n"
        . '        <img src="' . e(featured_badge_logo_url()) . '" alt="Featured on Local Legends Orlando" style="display:block; width:200px; max-width:100%; height:auto; margin:0 auto; border:0;">' . "\n"
        . '    </a>' . "\n"
        . '</div>';
}

function media_url(?string $fileName, string $fallback = 'assets/images/market.svg'): string {
    if (!$fileName) return url($fallback);
    return url(str_starts_with($fileName, 'assets/') ? $fileName : 'uploads/' . $fileName);
}


function format_external_url(string $url): string {
    $url = trim($url);
    if ($url === '') return '';
    return preg_match('/^https?:\/\//i', $url) ? $url : 'https://' . $url;
}


function google_maps_address_url(string $address): string {
    $address = trim($address);
    if ($address === '') return '';
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);
}

function phone_link_url(string $phone): string {
    $phone = trim($phone);
    if ($phone === '') return '';
    $normalized = preg_replace('/[^0-9+]+/', '', $phone) ?: '';
    return $normalized === '' ? '' : 'tel:' . $normalized;
}

function parse_social_links(?string $links): array {
    $items = [];
    foreach (preg_split('/[\r\n,]+/', normalize_article_text($links)) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $label = '';
        $href = $line;
        if (preg_match('/^([A-Za-z0-9 .&+-]+):\s*(.+)$/', $line, $parts)) {
            $label = trim($parts[1]);
            $href = trim($parts[2]);
            if (preg_match('/^\/\//', $href)) $href = 'https:' . $href;
            elseif (!preg_match('/^https?:\/\//i', $href) && preg_match('/^[^\s]+\.[^\s]+/', $href)) $href = 'https://' . $href;
        }
        if (!preg_match('/^https?:\/\//i', $href) && preg_match('/https?:\/\/\S+/i', $line, $match)) $href = $match[0];
        if ($label === '') $label = social_platform_from_url($href);
        $items[] = ['label' => $label ?: 'Social profile', 'url' => format_external_url($href), 'platform' => social_platform_from_url($label . ' ' . $href)];
    }
    return $items;
}

function social_platform_from_url(string $value): string {
    $value = strtolower($value);
    foreach (['facebook', 'instagram', 'tiktok', 'youtube', 'linkedin', 'pinterest', 'x.com', 'twitter'] as $platform) {
        if (str_contains($value, $platform)) return $platform === 'x.com' || $platform === 'twitter' ? 'x' : $platform;
    }
    return 'other';
}

function social_icon(string $platform): string {
    $icons = [
        'facebook' => '<path d="M13.5 8.5h2.75l.44-3H13.5V3.58c0-.87.24-1.46 1.59-1.46H16.8V-.56A23 23 0 0 0 14.32-.7c-2.45 0-4.13 1.5-4.13 4.25V5.5H7.42v3h2.77V16h3.31V8.5Z"/>',
        'instagram' => '<rect x="1.5" y="1.5" width="13" height="13" rx="3.5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="8" cy="8" r="3" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12.35" cy="3.8" r="1"/>',
        'tiktok' => '<path d="M9.35 1h2.45c.15 1.42.95 2.5 2.4 2.82v2.5a6.3 6.3 0 0 1-2.4-.78v5.35A4.68 4.68 0 1 1 7.12 6.2c.28 0 .55.03.82.08v2.53a2.2 2.2 0 1 0 1.41 2.06V1Z"/>',
        'youtube' => '<path d="M15.66 4.18a2 2 0 0 0-1.4-1.42C13.03 2.42 8 2.42 8 2.42s-5.03 0-6.26.34A2 2 0 0 0 .34 4.18 20.8 20.8 0 0 0 0 8a20.8 20.8 0 0 0 .34 3.82 2 2 0 0 0 1.4 1.42c1.23.34 6.26.34 6.26.34s5.03 0 6.26-.34a2 2 0 0 0 1.4-1.42A20.8 20.8 0 0 0 16 8a20.8 20.8 0 0 0-.34-3.82ZM6.4 10.4V5.6L10.55 8 6.4 10.4Z"/>',
        'linkedin' => '<path d="M3.58 5.34H.36V15.7h3.22V5.34ZM1.97.18A1.87 1.87 0 1 0 1.97 3.92 1.87 1.87 0 0 0 1.97.18ZM15.64 9.76c0-3.12-1.66-4.57-3.88-4.57a3.35 3.35 0 0 0-3.03 1.67V5.34H5.51V15.7h3.22v-5.13c0-1.35.26-2.67 1.94-2.67 1.65 0 1.67 1.55 1.67 2.76v5.04h3.22l.08-5.94Z"/>',
        'pinterest' => '<path d="M8 0a8 8 0 0 0-2.91 15.45c-.07-1.26-.01-2.76.31-4.13l1.03-4.36s-.26-.53-.26-1.31c0-1.23.71-2.15 1.6-2.15.76 0 1.12.57 1.12 1.25 0 .76-.48 1.89-.73 2.94-.21.88.44 1.6 1.31 1.6 1.57 0 2.78-1.66 2.78-4.05 0-2.12-1.52-3.6-3.7-3.6a3.83 3.83 0 0 0-4 3.84c0 .76.29 1.58.66 2.02.07.09.08.16.06.25l-.25 1.03c-.04.17-.13.2-.3.12-1.12-.52-1.82-2.16-1.82-3.48 0-2.83 2.06-5.43 5.93-5.43 3.11 0 5.53 2.22 5.53 5.18 0 3.09-1.95 5.58-4.65 5.58-.91 0-1.76-.47-2.05-1.03l-.56 2.12c-.2.78-.75 1.75-1.12 2.35.84.26 1.73.4 2.65.4A8 8 0 0 0 8 0Z"/>',
        'x' => '<path d="M1.2 1h3.92l3.54 4.73L12.8 1h1.58L9.39 6.69 15 15h-3.92L7.2 9.82 2.66 15H1.08l5.39-6.15L1.2 1Zm3.14 1.17H3.52l8.74 11.66h.82L4.34 2.17Z"/>',
        'other' => '<path d="M9 1h6v6h-2V4.41l-6.3 6.3-1.41-1.42L11.58 3H9V1Z"/><path d="M3 3h4v2H4v7h7V9h2v5H2V3h1Z"/>',
    ];
    $icon = $icons[$platform] ?? $icons['other'];
    return '<svg viewBox="0 0 16 16" aria-hidden="true" focusable="false">' . $icon . '</svg>';
}

function article_media_gallery(int $articleId): array {
    try {
        $statement = db()->prepare('SELECT m.* FROM media_uploads m JOIN article_media am ON am.media_id=m.id WHERE am.article_id=? ORDER BY am.sort_order, m.id');
        $statement->execute([$articleId]);
        return $statement->fetchAll();
    } catch (Throwable $exception) { return []; }
}

function slugify(string $value, string $fallback = 'story'): string {
    $value = str_replace(["'", "’", "‘", "`"], '', $value);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $value), '-'));
    return $slug ?: $fallback;
}

function compact_slug(string $slug): string {
    return preg_replace('/[^a-z0-9]+/', '', strtolower($slug)) ?: '';
}

function homepage_categories(): array {
    return [
        ['name' => 'Food & drink', 'slug' => 'restaurants', 'description' => 'Restaurants, cafés, and local flavor.'],
        ['name' => 'Health & wellness', 'slug' => 'health-wellness', 'description' => 'People helping Orlando feel its best.'],
        ['name' => 'Home & services', 'slug' => 'home-services', 'description' => 'The trusted teams behind everyday life.'],
        ['name' => 'Makers & creatives', 'slug' => 'makers-creatives', 'description' => 'Big ideas, beautiful work, and bold makers.'],
    ];
}

function ensure_homepage_categories(): void {
    try {
        $statement = db()->prepare('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name), slug=VALUES(slug), description=VALUES(description)');
        foreach (homepage_categories() as $category) {
            $statement->execute([$category['name'], $category['slug'], $category['description']]);
        }
    } catch (Throwable $exception) {}
}
function get_articles(int $limit = 12, ?string $category = null, ?string $tag = null, ?string $publicType = null): array {
    $sql = "SELECT DISTINCT a.*, m.file_name AS image, u.name AS author" . article_profile_select_sql() . optional_article_column('profile_backlink_url') . optional_article_column('profile_social_links') . optional_article_column('business_phone') . optional_article_column('business_address') . optional_article_column('profile_display_name') . optional_article_column('profile_label') . optional_article_column('profile_bio') . optional_article_column('profile_type') . article_public_type_select_sql() . " FROM articles a LEFT JOIN media_uploads m ON m.id=a.featured_image_id LEFT JOIN users u ON u.id=a.author_id" . article_profile_join_sql() . " LEFT JOIN article_categories ac ON ac.article_id=a.id LEFT JOIN categories c ON c.id=ac.category_id LEFT JOIN article_tags at ON at.article_id=a.id LEFT JOIN tags t ON t.id=at.tag_id WHERE a.status='published'";
    $params = [];
    if ($category) { $sql .= ' AND c.slug = ?'; $params[] = $category; }
    if ($tag) { $sql .= ' AND t.slug = ?'; $params[] = $tag; }
    if ($publicType) {
        if (in_array('public_type', article_columns(), true)) {
            $sql .= ' AND a.public_type = ?';
            $params[] = $publicType;
        } elseif (in_array('profile_type', article_columns(), true)) {
            $sql .= $publicType === 'article' ? " AND a.profile_type = 'author'" : " AND (a.profile_type IS NULL OR a.profile_type <> 'author')";
        } elseif ($publicType === 'article') {
            return [];
        }
    }
    $sql .= ' ORDER BY a.is_featured DESC, a.published_at DESC LIMIT ' . (int)$limit;
    $stmt = db()->prepare($sql); $stmt->execute($params); return $stmt->fetchAll();
}
function article_categories(int $articleId): array { $s=db()->prepare('SELECT c.* FROM categories c JOIN article_categories ac ON ac.category_id=c.id WHERE ac.article_id=?'); $s->execute([$articleId]); return $s->fetchAll(); }
function article_tags(int $articleId): array { $s=db()->prepare('SELECT t.* FROM tags t JOIN article_tags at ON at.tag_id=t.id WHERE at.article_id=?'); $s->execute([$articleId]); return $s->fetchAll(); }
function demo_articles(): array { return [
 ['title'=>'How East End Market Continues to Grow Community Through Food','slug'=>'east-end-market-community-through-food','excerpt'=>'Inside the local gathering place where Orlando makers, food lovers, and neighbors connect.','image'=>'assets/images/market.svg','author'=>'Local Legends Team','published_at'=>'2026-06-30','public_type'=>'story'],
 ['title'=>'Meet the Makers Bringing Color to Winter Park','slug'=>'winter-park-makers','excerpt'=>'These creative small-business owners are making every corner of the city feel more personal.','image'=>'assets/images/makers.svg','author'=>'Local Legends Team','published_at'=>'2026-06-21','public_type'=>'story'],
 ['title'=>'The Family Behind a Beloved Orlando Coffee Ritual','slug'=>'orlando-coffee-ritual','excerpt'=>'A conversation about hospitality, heritage, and finding joy in the everyday cup.','image'=>'assets/images/coffee.svg','author'=>'Local Legends Team','published_at'=>'2026-06-12','public_type'=>'story']
]; }

function public_articles(int $limit = 12, ?string $category = null, ?string $tag = null, ?string $publicType = null): array {
    try {
        $articles = get_articles($limit, $category, $tag, $publicType);
        if ($articles) return $articles;
    } catch (Throwable $exception) {}

    if ($category || $tag) return [];
    $demoArticles = demo_articles();
    if ($publicType) $demoArticles = array_values(array_filter($demoArticles, fn($article) => ($article['public_type'] ?? 'story') === $publicType));
    return array_slice($demoArticles, 0, $limit);
}

function public_stories(int $limit = 12, ?string $category = null, ?string $tag = null): array {
    return public_articles($limit, $category, $tag, 'story');
}

function public_editorial_articles(int $limit = 12, ?string $category = null, ?string $tag = null): array {
    return public_articles($limit, $category, $tag, 'article');
}

function published_article_by_slug(string $slug): ?array {
    try {
        $sql = "SELECT a.*, m.file_name AS image, u.name AS author" . article_profile_select_sql() . optional_article_column('profile_backlink_url') . optional_article_column('profile_social_links') . optional_article_column('business_phone') . optional_article_column('business_address') . optional_article_column('profile_display_name') . optional_article_column('profile_label') . optional_article_column('profile_bio') . optional_article_column('profile_type') . article_public_type_select_sql() . " FROM articles a LEFT JOIN media_uploads m ON m.id=a.featured_image_id LEFT JOIN users u ON u.id=a.author_id" . article_profile_join_sql() . " WHERE a.status IN ('published','preview') AND a.slug=? LIMIT 1";
        $stmt = db()->prepare($sql);
        $stmt->execute([$slug]);
        $article = $stmt->fetch();
        if ($article) return $article;

        $compactSlug = compact_slug($slug);
        if ($compactSlug === '') return null;
        $stmt = db()->query("SELECT a.*, m.file_name AS image, u.name AS author" . article_profile_select_sql() . optional_article_column('profile_backlink_url') . optional_article_column('profile_social_links') . optional_article_column('business_phone') . optional_article_column('business_address') . optional_article_column('profile_display_name') . optional_article_column('profile_label') . optional_article_column('profile_bio') . optional_article_column('profile_type') . article_public_type_select_sql() . " FROM articles a LEFT JOIN media_uploads m ON m.id=a.featured_image_id LEFT JOIN users u ON u.id=a.author_id" . article_profile_join_sql() . " WHERE a.status IN ('published','preview')");
        foreach ($stmt->fetchAll() as $candidate) {
            if (compact_slug((string) $candidate['slug']) === $compactSlug || slugify((string) $candidate['title']) === $slug) return $candidate;
        }
        return null;
    } catch (Throwable $exception) {
        return null;
    }
}

function search_articles(string $query, int $limit = 30): array {
    $query = trim($query);
    if ($query === '') return [];
    $pattern = '%' . $query . '%';
    $sql = "SELECT DISTINCT a.*, m.file_name AS image, u.name AS author" . article_public_type_select_sql() . "
        FROM articles a
        LEFT JOIN users u ON u.id=a.author_id" . article_profile_join_sql() . "
        LEFT JOIN media_uploads m ON m.id=a.featured_image_id
        LEFT JOIN article_categories ac ON ac.article_id=a.id
        LEFT JOIN categories c ON c.id=ac.category_id
        LEFT JOIN article_tags at ON at.article_id=a.id
        LEFT JOIN tags t ON t.id=at.tag_id
        WHERE a.status='published' AND (a.title LIKE ? OR a.content LIKE ? OR c.name LIKE ? OR t.name LIKE ?)
        ORDER BY a.is_featured DESC, a.published_at DESC LIMIT " . (int) $limit;
    try { $statement = db()->prepare($sql); $statement->execute([$pattern, $pattern, $pattern, $pattern]); return $statement->fetchAll(); }
    catch (Throwable $exception) { return []; }
}

function send_site_mail(string $to, string $subject, string $message, ?string $replyTo = null): bool {
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'From: ' . SITE_NAME . ' <' . ADMIN_EMAIL . '>',
    ];
    if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: ' . $replyTo;
    return mail($to, str_replace(["\r", "\n"], '', $subject), $message, implode("\r\n", $headers));
}

function ini_bytes(string $value): int {
    $value = trim($value);
    if ($value === '' || $value === '-1' || $value === '0') return PHP_INT_MAX;
    $unit = strtolower(substr($value, -1));
    $number = (float) $value;
    return (int) match ($unit) {
        'g' => $number * 1073741824,
        'm' => $number * 1048576,
        'k' => $number * 1024,
        default => $number,
    };
}

/**
 * When a POST body exceeds post_max_size, PHP silently discards $_POST and
 * $_FILES. Without this guard the CSRF check then fails with a bare 403 page,
 * which is what visitors uploading large phone photos were hitting.
 */
function guard_post_payload(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return;
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength <= 0) return;
    if ($contentLength > ini_bytes((string) ini_get('post_max_size')) || (empty($_POST) && empty($_FILES))) {
        throw new RuntimeException('Your submission was too large for the server to accept. Please use photos under 5 MB each, or fewer photos, and try again. Your written answers are still saved on this device.');
    }
}

function prevent_form_caching(): void {
    if (headers_sent()) return;
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Vary: Cookie');
}

function enforce_form_rate_limit(string $key, int $seconds = 45): void {
    start_session();
    $last = (int) ($_SESSION['form_rate_limits'][$key] ?? 0);
    if ($last && time() - $last < $seconds) throw new RuntimeException('Thanks—we received your message. Please wait a moment before submitting again.');
}

function record_form_submission(string $key): void {
    start_session();
    $_SESSION['form_rate_limits'][$key] = time();
}

function queue_form_fallback(string $type, array $values): ?string {
    $reference = strtoupper($type) . '-' . bin2hex(random_bytes(5));
    $record = json_encode([
        'reference' => $reference,
        'type' => $type,
        'created_at' => gmdate('c'),
        'values' => $values,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($record === false) return null;
    $path = __DIR__ . '/../uploads/form-fallbacks.ndjson';
    return file_put_contents($path, $record . PHP_EOL, FILE_APPEND | LOCK_EX) === false ? null : $reference;
}

function queued_form_fallbacks(string $type): array {
    $path = __DIR__ . '/../uploads/form-fallbacks.ndjson';
    if (!is_readable($path)) return [];
    $items = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $item = json_decode($line, true);
        if (is_array($item) && ($item['type'] ?? '') === $type) $items[] = $item;
    }
    return array_reverse($items);
}

function security_headers(): void {
    if (headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

function public_categories(): array {
    try {
        return db()->query("SELECT c.*, COUNT(DISTINCT a.id) AS article_count FROM categories c LEFT JOIN article_categories ac ON ac.category_id=c.id LEFT JOIN articles a ON a.id=ac.article_id AND a.status='published' GROUP BY c.id ORDER BY c.name")->fetchAll();
    } catch (Throwable $exception) { return []; }
}

function public_tags(): array {
    try {
        return db()->query("SELECT t.*, COUNT(DISTINCT a.id) AS article_count FROM tags t LEFT JOIN article_tags at ON at.tag_id=t.id LEFT JOIN articles a ON a.id=at.article_id AND a.status='published' GROUP BY t.id ORDER BY t.name")->fetchAll();
    } catch (Throwable $exception) { return []; }
}
