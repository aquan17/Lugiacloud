<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Str;

class SeoService
{
    public const BRAND_EMAIL = 'support@lugiacloud.com';
    public const BRAND_PHONE = '+84-862-579-104';
    public const ZALO_GROUP_URL = 'https://zalo.me/g/bh9hrrcujly5ab2pqmfj';

    /**
     * SEO metadata + JSON-LD + semantic <noscript> HTML cho Trang chủ (/).
     */
    public function home(array $plans, array $proxyProducts): array
    {
        $vpsPrices = array_values(array_filter(array_map(fn ($p) => (int) ($p['price_per_month'] ?? 0), $plans)));
        $proxyPrices = array_values(array_filter(array_map(fn ($p) => (int) ($p['price_per_month'] ?? 0), $proxyProducts)));

        $minVps = $vpsPrices ? min($vpsPrices) : 55000;
        $maxVps = $vpsPrices ? max($vpsPrices) : 850000;
        $minProxy = $proxyPrices ? min($proxyPrices) : 15000;
        $maxProxy = $proxyPrices ? max($proxyPrices) : 75000;

        $minVpsFmt = number_format($minVps, 0, ',', '.') . 'đ';
        $minProxyFmt = number_format($minProxy, 0, ',', '.') . 'đ';

        $title = "Thuê Cloud VPS Việt Nam & Proxy IPv4 Giá Rẻ Tự Động — LugiaCloud";
        $description = "Thuê Cloud VPS SSD Việt Nam đặt tại FPT Datacenter TP.HCM chỉ từ {$minVpsFmt}/tháng & Proxy IPv4 Việt Nam từ {$minProxyFmt}. Cài sẵn Windows/Linux, Anti-DDoS, kích hoạt tự động 60 giây.";

        $faqs = [
            [
                'q' => 'Cloud VPS tại LugiaCloud đặt ở đâu và có chống DDoS không?',
                'a' => 'Toàn bộ Cloud VPS của LugiaCloud đặt tại FPT Datacenter TP.HCM, sử dụng CPU Intel Xeon chuyên dụng, ổ cứng 100% SSD, băng thông không giới hạn và tích hợp sẵn chống DDoS cơ bản.',
            ],
            [
                'q' => 'Thuê VPS Windows hoặc Linux mất bao lâu để nhận máy?',
                'a' => 'Hệ thống khởi tạo tự động 24/7 ngay sau khi thanh toán thành công qua VietQR/PayOS. Thông tin IP, tài khoản và mật khẩu RDP/SSH hiển thị trực tiếp trong trang quản trị sau 1–3 phút.',
            ],
            [
                'q' => 'Proxy IPv4 Việt Nam có dùng được cho AdsPower, GoLogin, Proxifier không?',
                'a' => 'Có. Proxy IPv4 Datacenter và Dân Cư Việt Nam hỗ trợ đầy đủ cả HTTP/HTTPS và SOCKS5, tương thích tốt với AdsPower, GoLogin, GemLogin, Proxifier và các công cụ tự động hóa.',
            ],
            [
                'q' => 'Thuê VPS dài hạn có được giảm giá thêm không?',
                'a' => 'Có. Khi đăng ký hoặc gia hạn chu kỳ dài (2 tháng đến 3 năm), hệ thống tự động giảm từ 2% đến 12%, đồng thời thành viên mới còn nhận ưu đãi giảm thêm đơn đầu tiên.',
            ],
        ];

        $graph = [
            [
                '@type' => 'WebSite',
                '@id' => url('/') . '#website',
                'url' => url('/'),
                'name' => 'LugiaCloud',
                'inLanguage' => 'vi-VN',
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => url('/blog') . '?search={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@type' => 'Product',
                'name' => 'Cloud VPS SSD Việt Nam (FPT Datacenter TP.HCM)',
                'description' => 'Máy chủ ảo Cloud VPS Windows & Linux chuyên dụng, ổ cứng SSD tốc độ cao, Anti-DDoS, quản trị toàn diện 24/7.',
                'brand' => ['@type' => 'Brand', 'name' => 'LugiaCloud'],
                'image' => asset('og-cover.jpg'),
                'offers' => [
                    '@type' => 'AggregateOffer',
                    'priceCurrency' => 'VND',
                    'lowPrice' => $minVps,
                    'highPrice' => $maxVps,
                    'offerCount' => max(1, count($plans)),
                    'availability' => 'https://schema.org/InStock',
                    'url' => url('/pricing'),
                ],
            ],
            [
                '@type' => 'Product',
                'name' => 'Proxy IPv4 Việt Nam (HTTP/SOCKS5 Riêng 1:1 & Dân Cư)',
                'description' => 'Proxy IPv4 Việt Nam tốc độ cao hỗ trợ HTTP & SOCKS5, kích hoạt tức thì cho MMO, trình duyệt ẩn danh và SEO.',
                'brand' => ['@type' => 'Brand', 'name' => 'LugiaCloud'],
                'image' => asset('og-cover.jpg'),
                'offers' => [
                    '@type' => 'AggregateOffer',
                    'priceCurrency' => 'VND',
                    'lowPrice' => $minProxy,
                    'highPrice' => $maxProxy,
                    'offerCount' => max(1, count($proxyProducts)),
                    'availability' => 'https://schema.org/InStock',
                    'url' => url('/pricing'),
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $f['a'],
                    ],
                ], $faqs),
            ],
        ];

        $planItems = collect($plans)->map(function ($p) {
            $name = e($p['name'] ?? 'Cloud VPS');
            $specs = e(($p['cores'] ?? 1) . ' vCPU · ' . ($p['ram'] ?? 1) . 'GB RAM · ' . ($p['disk'] ?? 20) . 'GB SSD');
            $price = number_format((int) ($p['price_per_month'] ?? 0), 0, ',', '.') . 'đ/tháng';
            return "<li><strong>{$name}</strong> ({$specs}) — {$price}</li>";
        })->implode('');

        $proxyItems = collect($proxyProducts)->map(function ($p) {
            $name = e($p['name'] ?? 'Proxy IPv4');
            $price = number_format((int) ($p['price_per_month'] ?? 0), 0, ',', '.') . 'đ/tháng';
            return "<li><strong>{$name}</strong> — {$price}</li>";
        })->implode('');

        $faqHtml = collect($faqs)->map(fn ($f) => '<dt><strong>' . e($f['q']) . '</strong></dt><dd>' . e($f['a']) . '</dd>')->implode('');

        $noscript = '<main>'
            . '<h1>LugiaCloud — Thuê Cloud VPS SSD &amp; Proxy IPv4 Việt Nam Tự Động</h1>'
            . '<p>' . e($description) . '</p>'
            . '<nav><a href="' . e(url('/pricing')) . '">Bảng giá Cloud VPS</a> | '
            . '<a href="' . e(url('/servers/store')) . '">Máy chủ vật lý Dedicated</a> | '
            . '<a href="' . e(url('/blog')) . '">Blog &amp; Hướng dẫn kỹ thuật</a> | '
            . '<a href="' . e(url('/support')) . '">Trung tâm hỗ trợ 24/7</a></nav>'
            . ($planItems ? "<h2>Bảng giá Cloud VPS SSD Việt Nam</h2><ul>{$planItems}</ul>" : '')
            . ($proxyItems ? "<h2>Bảng giá Proxy IPv4 Việt Nam</h2><ul>{$proxyItems}</ul>" : '')
            . "<h2>Câu hỏi thường gặp</h2><dl>{$faqHtml}</dl>"
            . '</main>';

        return [
            'title' => $title,
            'description' => $description,
            'robots' => 'index, follow',
            'type' => 'website',
            'canonical' => url('/'),
            'image' => asset('og-cover.jpg'),
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@graph' => $graph,
            ],
            'noscript_html' => $noscript,
        ];
    }

    /**
     * SEO metadata + Product ItemList JSON-LD cho trang Bảng giá (/pricing).
     */
    public function pricing(array $plans, bool $isPrivateStore = false): array
    {
        $prices = array_values(array_filter(array_map(fn ($p) => (int) ($p['price_per_month'] ?? 0), $plans)));
        $minPrice = $prices ? min($prices) : 55000;
        $minFmt = number_format($minPrice, 0, ',', '.') . 'đ';

        $title = "Bảng Giá Thuê Cloud VPS SSD Việt Nam (Từ {$minFmt}/tháng) — LugiaCloud";
        $description = "Xem bảng giá thuê Cloud VPS SSD Việt Nam đặt tại FPT Datacenter TP.HCM từ {$minFmt}/tháng (1–16 vCPU, RAM 1–32GB, Unlimited băng thông, Anti-DDoS). Giảm thêm tới 12% cho chu kỳ dài.";

        $itemListElements = [];
        $pos = 1;
        foreach ($plans as $p) {
            $price = (int) ($p['price_per_month'] ?? 0);
            $name = (string) ($p['name'] ?? 'Cloud VPS');
            $specs = ($p['cores'] ?? 1) . ' vCPU, ' . ($p['ram'] ?? 1) . 'GB RAM, ' . ($p['disk'] ?? 20) . 'GB SSD';
            $itemListElements[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'item' => [
                    '@type' => 'Product',
                    'name' => "{$name} ({$specs})",
                    'description' => (string) ($p['desc'] ?? "Gói {$name} đặt tại FPT Datacenter TP.HCM, hỗ trợ Windows/Linux."),
                    'brand' => ['@type' => 'Brand', 'name' => 'LugiaCloud'],
                    'offers' => [
                        '@type' => 'Offer',
                        'priceCurrency' => 'VND',
                        'price' => $price,
                        'availability' => 'https://schema.org/InStock',
                        'url' => url('/pricing'),
                    ],
                ],
            ];
        }

        $rowsHtml = collect($plans)->map(function ($p) {
            $name = e($p['name'] ?? 'Cloud VPS');
            $cpu = (int) ($p['cores'] ?? 1);
            $ram = (int) ($p['ram'] ?? 1);
            $disk = (int) ($p['disk'] ?? 20);
            $desc = e($p['desc'] ?? '');
            $price = number_format((int) ($p['price_per_month'] ?? 0), 0, ',', '.') . 'đ/tháng';
            return "<tr><td>{$name}</td><td>{$cpu} vCPU</td><td>{$ram} GB</td><td>{$disk} GB SSD</td><td>{$price}</td><td>{$desc}</td></tr>";
        })->implode('');

        $noscript = '<main>'
            . '<h1>Bảng giá thuê Cloud VPS SSD Việt Nam — LugiaCloud</h1>'
            . '<p>' . e($description) . '</p>'
            . ($rowsHtml ? "<table><thead><tr><th>Gói</th><th>CPU</th><th>RAM</th><th>Ổ cứng</th><th>Giá/tháng</th><th>Mô tả</th></tr></thead><tbody>{$rowsHtml}</tbody></table>" : '')
            . '<p><a href="' . e(url('/')) . '">Trang chủ</a> | <a href="' . e(url('/blog')) . '">Hướng dẫn sử dụng VPS &amp; Proxy</a> | <a href="' . e(url('/support')) . '">Liên hệ hỗ trợ</a></p>'
            . '</main>';

        return [
            'title' => $title,
            'description' => $description,
            'robots' => $isPrivateStore ? 'noindex, follow' : 'index, follow',
            'type' => 'website',
            'canonical' => url('/pricing'),
            'image' => asset('og-cover.jpg'),
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => url('/')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Bảng giá Cloud VPS', 'item' => url('/pricing')],
                        ],
                    ],
                    [
                        '@type' => 'ItemList',
                        'name' => 'Bảng giá Cloud VPS Việt Nam LugiaCloud',
                        'itemListElement' => $itemListElements,
                    ],
                ],
            ],
            'noscript_html' => $noscript,
        ];
    }

    /**
     * SEO metadata cho trang Máy chủ vật lý Dedicated Server (/servers/store).
     */
    public function dedicatedStore(array $servers): array
    {
        $title = 'Thuê Máy Chủ Vật Lý (Dedicated Server) Việt Nam — LugiaCloud';
        $description = 'Thuê máy chủ vật lý Dedicated Server tài nguyên riêng 100% tại Datacenter Việt Nam. Hỗ trợ toàn quyền IPMI/iDRAC, băng thông tốc độ cao, kỹ thuật trực 24/7.';

        $items = collect($servers)->map(function ($s, $idx) {
            $name = (string) ($s['name'] ?? 'Dedicated Server');
            $price = (int) ($s['monthly_price'] ?? $s['price_per_month'] ?? 0);
            return [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'item' => [
                    '@type' => 'Product',
                    'name' => $name,
                    'description' => (string) ($s['description'] ?? $name),
                    'brand' => ['@type' => 'Brand', 'name' => 'LugiaCloud'],
                    'offers' => [
                        '@type' => 'Offer',
                        'priceCurrency' => 'VND',
                        'price' => $price,
                        'availability' => 'https://schema.org/InStock',
                        'url' => url('/servers/store'),
                    ],
                ],
            ];
        })->values()->all();

        $listHtml = collect($servers)->map(function ($s) {
            $name = e($s['name'] ?? 'Dedicated Server');
            $price = number_format((int) ($s['monthly_price'] ?? $s['price_per_month'] ?? 0), 0, ',', '.') . 'đ/tháng';
            return "<li><strong>{$name}</strong> — {$price}</li>";
        })->implode('');

        return [
            'title' => $title,
            'description' => $description,
            'robots' => 'index, follow',
            'type' => 'website',
            'canonical' => url('/servers/store'),
            'image' => asset('og-cover.jpg'),
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => url('/')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Máy chủ vật lý Dedicated', 'item' => url('/servers/store')],
                        ],
                    ],
                    [
                        '@type' => 'ItemList',
                        'name' => 'Danh mục Máy chủ vật lý Dedicated Server',
                        'itemListElement' => $items,
                    ],
                ],
            ],
            'noscript_html' => '<main><h1>Thuê Máy Chủ Vật Lý (Dedicated Server) Việt Nam</h1><p>' . e($description) . '</p>' . ($listHtml ? "<ul>{$listHtml}</ul>" : '') . '</main>',
        ];
    }

    /**
     * SEO metadata cho trang Hỗ trợ (/support).
     */
    public function support(): array
    {
        $title = 'Trung Tâm Hỗ Trợ Kỹ Thuật 24/7 & Liên Hệ — LugiaCloud';
        $description = 'Liên hệ đội ngũ kỹ thuật LugiaCloud hỗ trợ Cloud VPS Windows/Linux & Proxy IPv4 Việt Nam 24/7 qua Zalo và Ticket. Xử lý nhanh sự cố mạng, cài OS và nâng cấp cấu hình.';

        return [
            'title' => $title,
            'description' => $description,
            'robots' => 'index, follow',
            'type' => 'website',
            'canonical' => url('/support'),
            'image' => asset('og-cover.jpg'),
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => url('/')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Hỗ trợ kỹ thuật', 'item' => url('/support')],
                        ],
                    ],
                    [
                        '@type' => 'ContactPage',
                        'name' => 'Trung tâm hỗ trợ kỹ thuật LugiaCloud',
                        'url' => url('/support'),
                        'description' => $description,
                    ],
                ],
            ],
            'noscript_html' => '<main><h1>Trung tâm hỗ trợ kỹ thuật 24/7 — LugiaCloud</h1><p>' . e($description) . '</p><p>Hotline/Zalo: ' . e(self::BRAND_PHONE) . ' · Email: ' . e(self::BRAND_EMAIL) . '</p><p><a href="' . e(url('/pricing')) . '">Xem bảng giá VPS &amp; Proxy</a> | <a href="' . e(url('/blog')) . '">Hướng dẫn kỹ thuật</a></p></main>',
        ];
    }

    /**
     * SEO metadata + semantic HTML cho danh sách Blog (/blog).
     */
    public function blogIndex(array $items, ?array $featured = null, bool $hasFilter = false): array
    {
        $title = 'Blog & Hướng Dẫn Cloud VPS, Proxy IPv4 Việt Nam — LugiaCloud';
        $description = 'Tổng hợp hướng dẫn đăng nhập Cloud VPS Windows/Linux (RDP/SSH), cài đặt Proxy IPv4 Việt Nam cho AdsPower/GoLogin/Proxifier và kinh nghiệm tối ưu máy chủ.';

        $all = $featured ? array_merge([$featured], $items) : $items;
        $listItems = [];
        $htmlItems = '';
        foreach ($all as $idx => $a) {
            $slug = (string) ($a['slug'] ?? '');
            if ($slug === '') {
                continue;
            }
            $articleUrl = url('/blog/' . $slug);
            $aTitle = (string) ($a['title'] ?? '');
            $aExcerpt = (string) ($a['excerpt'] ?? '');
            $listItems[] = [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'url' => $articleUrl,
                'name' => $aTitle,
            ];
            $htmlItems .= '<article><h2><a href="' . e($articleUrl) . '">' . e($aTitle) . '</a></h2><p>' . e($aExcerpt) . '</p></article>';
        }

        return [
            'title' => $title,
            'description' => $description,
            'robots' => $hasFilter ? 'noindex, follow' : 'index, follow',
            'type' => 'website',
            'canonical' => url('/blog'),
            'image' => asset('og-cover.jpg'),
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => url('/')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog & Hướng dẫn', 'item' => url('/blog')],
                        ],
                    ],
                    [
                        '@type' => 'CollectionPage',
                        'name' => $title,
                        'url' => url('/blog'),
                        'mainEntity' => [
                            '@type' => 'ItemList',
                            'itemListElement' => $listItems,
                        ],
                    ],
                ],
            ],
            'noscript_html' => '<main><h1>Blog &amp; Hướng dẫn Cloud VPS, Proxy IPv4 — LugiaCloud</h1><p>' . e($description) . '</p>' . $htmlItems . '</main>',
        ];
    }

    /**
     * Semantic <noscript> HTML chuẩn cho trang Chi tiết bài viết Blog (/blog/{slug})
     * giúp Googlebot đọc trọn vẹn nội dung bài viết ngay ở lần tải HTML đầu tiên.
     */
    public function blogArticleNoscript(Article $article): string
    {
        $title = e($article->title);
        $excerpt = e($article->excerpt ?: '');
        $plainBody = Str::markdown((string) $article->content, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return '<main><article>'
            . "<h1>{$title}</h1>"
            . ($excerpt !== '' ? "<p>{$excerpt}</p>" : '')
            . "<div>{$plainBody}</div>"
            . '<nav><a href="' . e(url('/blog')) . '">Xem thêm bài hướng dẫn khác</a> | <a href="' . e(url('/pricing')) . '">Xem bảng giá Cloud VPS &amp; Proxy IPv4</a></nav>'
            . '</article></main>';
    }

    /**
     * Metadata chặn lập chỉ mục (noindex, follow) cho các trang Auth (/login, /register, /password/*).
     */
    public function noindex(string $title, ?string $description = null): array
    {
        return [
            'title' => $title,
            'description' => $description ?: 'Cổng quản trị tài khoản Cloud VPS & Proxy IPv4 LugiaCloud.',
            'robots' => 'noindex, follow',
            'type' => 'website',
            'canonical' => url()->current(),
        ];
    }
}
