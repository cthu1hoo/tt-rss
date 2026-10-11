<?php

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;

class UrlHelper {
    const EXTRA_HREF_SCHEMES = [
        "magnet",
        "mailto",
        "tel"
    ];

    const EXTRA_SCHEMES_BY_CONTENT_TYPE = [
        "application/x-bittorrent" => [ "magnet" ],
    ];

    /** default list of private/reserved IP ranges blocked by SSRF protection;
     * individual ranges can be excepted with Config::SSRF_ALLOWED_CIDRS */
    const SSRF_BLOCKED_CIDRS = [
        // IPv4
        '127.0.0.0/8',     // loopback
        '0.0.0.0/8',       // "this" network (effectively loopback when connected to)
        '10.0.0.0/8',      // private (RFC 1918)
        '172.16.0.0/12',   // private (RFC 1918)
        '192.168.0.0/16',  // private (RFC 1918)
        '100.64.0.0/10',   // CGNAT (RFC 6598)
        '169.254.0.0/16',  // link-local (includes cloud metadata endpoints)
        // IPv6
        '::1/128',         // loopback
        'fc00::/7',        // unique local addresses (ULA)
        'fe80::/10',       // link-local
    ];

    /** @deprecated Use FetchResult instead */
    static string $fetch_last_error = '';
    /** @deprecated Use FetchResult instead */
    static int $fetch_last_error_code = -1;
    /** @deprecated Use FetchResult instead */
    static string $fetch_last_error_content = '';
    /** @deprecated Use FetchResult instead */
    static string $fetch_last_content_type = '';
    /** @deprecated Use FetchResult instead */
    static string $fetch_last_modified = '';
    /** @deprecated Use FetchResult instead */
    static string $fetch_effective_url = '';
    /** @deprecated Use FetchResult instead */
    static string $fetch_effective_ip_addr = '';

    public static ?GuzzleHttp\ClientInterface $client = null;

    private static function get_client(): GuzzleHttp\ClientInterface {
        if (self::$client == null) {
            self::$client = new GuzzleHttp\Client([
                GuzzleHttp\RequestOptions::COOKIES => false,
                GuzzleHttp\RequestOptions::PROXY => Config::get(Config::HTTP_PROXY) ?: null,
            ]);
        }

        return self::$client;
    }

    /**
     * @param array<string, string|int> $parts
     */
    static function build_url(array $parts): string {
        $tmp = $parts['scheme'] . "://" . $parts['host'];

        if (isset($parts['port'])) $tmp .= ':' . $parts['port'];
        if (isset($parts['path'])) $tmp .= $parts['path'];
        if (isset($parts['query'])) $tmp .= '?' . $parts['query'];
        if (isset($parts['fragment'])) $tmp .= '#' . $parts['fragment'];

        return $tmp;
    }

    /**
     * Converts a (possibly) relative URL to a absolute one, using provided base URL.
     * Provides some exceptions for additional schemes like data: if called with owning element/attribute.
     *
     * @param string $base_url     Base URL (i.e. from where the document is)
     * @param string $rel_url Possibly relative URL in the document
     * @param string $owner_element Owner element tag name (i.e. "a") (optional)
     * @param string $owner_attribute Owner attribute (i.e. "href") (optional)
     * @param string $content_type URL content type as specified by enclosures, etc.
     *
     * @return string Absolute URL or empty string on failure
     */
    public static function rewrite_relative($base_url,
                $rel_url,
                string $owner_element = "",
                string $owner_attribute = "",
                string $content_type = ""): string {

        $rel_parts = parse_url($rel_url);

        if (!$rel_url) return $base_url;


        if ($rel_parts === false) {
            return '';
        }

        if (!empty($rel_parts['host']) && !empty($rel_parts['scheme'])) {
            return self::validate($rel_url);

        // protocol-relative URL (rare but they exist)
        } else if (str_starts_with($rel_url, "//")) {
            return self::validate("https:" . $rel_url);
        // allow some extra schemes for A href
        } else if (in_array($rel_parts["scheme"] ?? "", self::EXTRA_HREF_SCHEMES, true) &&
                $owner_element == "a" &&
                $owner_attribute == "href") {
            return $rel_url;
        // allow some extra schemes for links with feed-specified content type i.e. enclosures
        } else if ($content_type &&
                isset(self::EXTRA_SCHEMES_BY_CONTENT_TYPE[$content_type]) &&
                in_array($rel_parts["scheme"], self::EXTRA_SCHEMES_BY_CONTENT_TYPE[$content_type])) {
            return $rel_url;
        // allow limited subset of inline base64-encoded images for IMG elements
        } else if (($rel_parts["scheme"] ?? "") == "data" &&
                preg_match('%^image/(webp|gif|jpg|png|svg);base64,%', $rel_parts["path"]) &&
                $owner_element == "img" &&
                $owner_attribute == "src") {
            return $rel_url;
        // unrecognized absolute URL (has scheme but no host) — reject
        } else if (($rel_parts["scheme"] ?? "") && empty($rel_parts['host'])) {
            return '';
        } else {
            $base_parts = parse_url($base_url);

            $rel_parts['host'] = $base_parts['host'] ?? "";
            $rel_parts['scheme'] = $base_parts['scheme'] ?? "";

            if ($rel_parts['path'] ?? "") {

                // we append dirname() of base path to relative URL path as per RFC 3986 section 5.2.2
                $base_path = with_trailing_slash(dirname($base_parts['path'] ?? ""));

                // 1. absolute relative path (/test.html) = no-op, proceed as is

                // 2. dotslash relative URI (./test.html) - strip "./", append base path
                if (str_starts_with($rel_parts['path'], './')) {
                    $rel_parts['path'] = $base_path . substr($rel_parts['path'], 2);
                // 3. anything else relative (test.html) - append dirname() of base path
                } else if (!str_starts_with($rel_parts['path'], '/')) {
                    $rel_parts['path'] = $base_path . $rel_parts['path'];
                }

                //$rel_parts['path'] = str_replace("/./", "/", $rel_parts['path']);
                //$rel_parts['path'] = str_replace("//", "/", $rel_parts['path']);
            }

            return self::validate(self::build_url($rel_parts));
        }
    }

    /** extended filtering involves validation for safe ports and loopback
     * @return string the validated URL, or empty string if invalid
     */
    static function validate(string $url, bool $extended_filtering = false): string {

        $url = trim($url);

        # fix protocol-relative URLs
        if (str_starts_with($url, "//"))
            $url = "https:" . $url;

        $tokens = parse_url($url);

        // this isn't really necessary because filter_var(... FILTER_VALIDATE_URL) requires host and scheme
        // as per https://php.watch/versions/7.3/filter-var-flag-deprecation but it might save time
        if (empty($tokens['host']))
            return '';

        if (!in_array(strtolower($tokens['scheme']), ['http', 'https']))
            return '';

        //convert IDNA hostname to punycode if possible
        if (function_exists("idn_to_ascii")) {
            if (mb_detect_encoding($tokens['host']) != 'ASCII') {
                if (defined('IDNA_NONTRANSITIONAL_TO_ASCII') && defined('INTL_IDNA_VARIANT_UTS46')) {
                    $tokens['host'] = idn_to_ascii($tokens['host'], IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46);
                } else {
                    $tokens['host'] = idn_to_ascii($tokens['host']);
                }

                // if `idn_to_ascii` failed
                if ($tokens['host'] === false) {
                    return '';
                }
            }
        }

        // separate set of tokens with urlencoded 'path' because filter_var() rightfully fails on non-latin characters
        // (used for validation only, we actually request the original URL, in case of urlencode breaking it)
        $tokens_filter_var = $tokens;

        if ($tokens['path'] ?? false) {
            $tokens_filter_var['path'] = implode("/",
                                        array_map("rawurlencode",
                                            array_map("rawurldecode",
                                                explode("/", $tokens['path']))));
        }

        $url = self::build_url($tokens);
        $url_filter_var = self::build_url($tokens_filter_var);

        if (filter_var($url_filter_var, FILTER_VALIDATE_URL) === false)
            return '';

        if (!getenv('IS_INTEGRATION_TESTING') && $extended_filtering) {
            if (!in_array($tokens['port'] ?? '', [80, 443, '']))
                return '';

            if (strtolower($tokens['host']) == 'localhost' || $tokens['host'] == '::1'
                || str_starts_with($tokens['host'], '127.'))
                return '';
        }

        return $url;
    }

    /**
     * Unpacks a binary address from inet_pton(), translating IPv4-mapped IPv6
     * (::ffff:a.b.c.d) addresses to plain IPv4 binary form so that they are
     * compared against their IPv4 ranges.
     */
    private static function normalize_ip_binary(string $bin): string {
        if (strlen($bin) === 16 && substr($bin, 0, 12) === str_repeat("\x00", 10) . "\xff\xff")
            return substr($bin, 12);

        return $bin;
    }

    /**
     * @return bool whether the given IP address falls within the given CIDR range.
     * Addresses of different families (IPv4 vs IPv6) never match.
     */
    static function ip_in_cidr(string $ip, string $cidr): bool {
        $ip_bin = @inet_pton($ip);
        if ($ip_bin === false)
            return false;

        $ip_bin = self::normalize_ip_binary($ip_bin);

        [$net, $mask_bits] = array_pad(explode('/', $cidr, 2), 2, null);

        $net_bin = @inet_pton(trim($net));
        if ($net_bin === false)
            return false;

        $net_bin = self::normalize_ip_binary($net_bin);

        $mask_bits = ($mask_bits === null) ? strlen($net_bin) * 8 : (int)$mask_bits;

        // different address families can never match
        if (strlen($ip_bin) !== strlen($net_bin))
            return false;

        if ($mask_bits < 0 || $mask_bits > strlen($net_bin) * 8)
            return false;

        $full_bytes = intdiv($mask_bits, 8);

        if ($full_bytes > 0 && strncmp($ip_bin, $net_bin, $full_bytes) !== 0)
            return false;

        $rest_bits = $mask_bits % 8;

        if ($rest_bits > 0) {
            $mask = (0xff << (8 - $rest_bits)) & 0xff;

            if ((ord($ip_bin[$full_bytes]) & $mask) !== (ord($net_bin[$full_bytes]) & $mask))
                return false;
        }

        return true;
    }

    /**
     * @return bool whether the given IP address falls in one of the private/reserved
     * ranges blocked by SSRF protection (before any SSRF_ALLOWED_CIDRS exceptions)
     */
    static function is_blocked_ip(string $ip): bool {
        foreach (self::SSRF_BLOCKED_CIDRS as $cidr) {
            if (self::ip_in_cidr($ip, $cidr))
                return true;
        }

        return false;
    }

    /**
     * Resolves given host to all known A/AAAA addresses.
     * Literal (IPv4/IPv6) hosts are returned as-is.
     *
     * @return list<string>
     */
    static function resolve_host_ips(string $host): array {
        $host = trim($host, '[]'); // strip enclosing brackets from IPv6 literals

        if (filter_var($host, FILTER_VALIDATE_IP))
            return [$host];

        $ips = [];
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ip']))
                    array_push($ips, $record['ip']);

                if (isset($record['ipv6']))
                    array_push($ips, $record['ipv6']);
            }
        }

        return $ips;
    }

    /**
     * Applies SSRF policy to already resolved addresses: if any of them falls
     * in a blocked (private/reserved) range and is not explicitly excepted via
     * Config::SSRF_ALLOWED_CIDRS, it must not be fetched.
     *
     * @param list<string> $ips
     * @return string empty string if the addresses are allowed, otherwise the rejection reason
     */
    static function ssrf_check_ips(array $ips): string {
        if (count($ips) === 0)
            return 'Host does not resolve to any address';

        $allowed_cidrs = array_filter(
            array_map('trim', explode(',', (string)Config::get(Config::SSRF_ALLOWED_CIDRS))));

        foreach ($ips as $ip) {
            if (!self::is_blocked_ip($ip))
                continue;

            foreach ($allowed_cidrs as $cidr) {
                if (self::ip_in_cidr($ip, $cidr))
                    continue 2;
            }

            return "Host resolved to a blocked address: $ip";
        }

        return '';
    }

    /**
     * Convenience method: resolves the host and applies SSRF policy to all resolved addresses.
     *
     * @return string empty string if the host is allowed, otherwise the rejection reason
     */
    static function ssrf_check_host(string $host): string {
        return self::ssrf_check_ips(self::resolve_host_ips($host));
    }

    static function resolve_redirects(string $url, int $timeout): false|string {
        $client = self::get_client();

        try {
            $response = $client->request('HEAD', $url, [
                GuzzleHttp\RequestOptions::CONNECT_TIMEOUT => $timeout ?: Config::get(Config::FILE_FETCH_CONNECT_TIMEOUT),
                GuzzleHttp\RequestOptions::TIMEOUT => $timeout ?: Config::get(Config::FILE_FETCH_TIMEOUT),
                GuzzleHttp\RequestOptions::ALLOW_REDIRECTS => ['max' => 10, 'track_redirects' => true],
                GuzzleHttp\RequestOptions::HTTP_ERRORS => false,
                GuzzleHttp\RequestOptions::HEADERS => [
                    'User-Agent' => Config::get_user_agent(),
                    'Connection' => 'close',
                ],
            ]);
        } catch (Exception $ex) {
            return false;
        }

        // If a history header value doesn't exist there was no redirection and the original URL is fine.
        $history_header = $response->getHeader(GuzzleHttp\RedirectMiddleware::HISTORY_HEADER);
        return ($history_header ? end($history_header) : $url);
    }

    /**
     * @deprecated Use UrlFetcher::fetch() instead, which returns a tuple of (body, FetchResult).
     *             This method delegates to UrlFetcher for backward compatibility.
     *
     * @param array<string, bool|int|string>|string $options
     * @return false|string false if something went wrong, otherwise string contents
     */
    // TODO: max_size currently only works for CURL transfers
    // TODO: multiple-argument way is deprecated, first parameter is an array now
    public static function fetch(array|string $options /* previously: 0: $url , 1: $type = false, 2: $login = false, 3: $pass = false,
                4: $post_query = false, 5: $timeout = 15, 6: $timestamp = 0, 7: $useragent = false, 8: $encoding = false,
                9: $auth_type = "basic" */): false|string {

        [$body, $result] = (new UrlFetcher())->fetch($options);

        // Copy error state back to static properties for backward compatibility
        self::$fetch_last_error = $result->error;
        self::$fetch_last_error_code = $result->statusCode;
        self::$fetch_last_error_content = $result->errorContent;
        self::$fetch_last_content_type = $result->contentType;
        self::$fetch_last_modified = $result->lastModified;
        self::$fetch_effective_url = $result->effectiveUrl;
        self::$fetch_effective_ip_addr = $result->effectiveIpAddr;

        return $body ?? false;
    }

    /**
     * @return false|string false if the provided URL didn't match expected patterns, otherwise the video ID string
     */
    public static function url_to_youtube_vid(string $url): false|string {
        $url = str_replace("youtube.com", "youtube-nocookie.com", $url);

        $regexps = [
            "/\/\/www\.youtube-nocookie\.com\/v\/([\w-]+)/",
            "/\/\/www\.youtube-nocookie\.com\/embed\/([\w-]+)/",
            "/\/\/www\.youtube-nocookie\.com\/watch\?v=([\w-]+)/",
            "/\/\/youtu.be\/([\w-]+)/",
        ];

        foreach ($regexps as $re) {
            $matches = [];

            if (preg_match($re, $url, $matches)) {
                return $matches[1];
            }
        }

        return false;
    }


}
