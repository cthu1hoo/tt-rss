<?php

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\RequestOptions;
use GuzzleHttp\RedirectMiddleware;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;

/**
 * Instance-based HTTP fetcher.  Each instance maintains its own state,
 * avoiding the global-state pitfalls of the legacy static UrlHelper::fetch().
 *
 * To be used directly by new code; UrlHelper::fetch() delegates to this
 * class for backward compatibility.
 */
class UrlFetcher {
    private ?GuzzleHttp\ClientInterface $client = null;

    private string $fetch_last_error = '';
    private int $fetch_last_status_code = -1;
    private string $fetch_last_error_content = '';
    private string $fetch_last_content_type = '';
    private string $fetch_last_modified = '';
    private string $fetch_effective_url = '';
    private string $fetch_effective_ip_addr = '';

    /**
     * @param array<string, mixed> $config Optional Guzzle client defaults (e.g. proxy)
     */
    public function __construct(array $config = []) {
        if (!empty($config)) {
            $this->client = new Client($config);
        }
    }

    private function get_client(): GuzzleHttp\ClientInterface {
        if ($this->client === null) {
            $this->client = new GuzzleHttp\Client([
                RequestOptions::COOKIES => false,
                RequestOptions::PROXY => Config::get(Config::HTTP_PROXY) ?: null,
            ]);
        }

        return $this->client;
    }

    /**
     * Convenience static method: creates a UrlFetcher and fetches in one call.
     * For advanced use (custom config, multiple fetches with shared client),
     * instantiate UrlFetcher directly.
     *
     * @param array<string, bool|int|string>|string $options
     * @return array{0: ?string, 1: FetchResult} Tuple of (body, FetchResult).
     *         Body is null on failure; FetchResult contains error metadata and response headers in all cases.
     */
    // TODO: max_size currently only works for CURL transfers
    // TODO: multiple-argument way is deprecated, first parameter is an array now
    public static function fetch(array|string $options /* previously: 0: $url , 1: $type = false, 2: $login = false, 3: $pass = false,
                4: $post_query = false, 5: $timeout = 15, 6: $timestamp = 0, 7: $useragent = false, 8: $encoding = false,
                9: $auth_type = "basic" */): array {

        $body = null;

        /** @var ?FetchResult */
        $fetch_result = null;

        PluginHost::getInstance()->chain_hooks_callback(PluginHost::HOOK_FETCH_URL,
            function ($result, $plugin) use (&$body, &$fetch_result) {

                /** @var ?FetchResult $fetch_result */
                [$body, $fetch_result] = $result;

                // run until first success
                return $body !== null && ($fetch_result && $fetch_result->isSuccess());
            },
            $options);

        if ($body !== null && ($fetch_result && $fetch_result->isSuccess()))
            return [$body, $fetch_result];
        else
            return (new self())->fetchInstance($options);
    }

    /**
     * @param array<string, bool|int|string>|string $options
     * @return array{0: ?string, 1: FetchResult} Tuple of (body, FetchResult).
     *         Body is null on failure; FetchResult contains error metadata and response headers in all cases.
     */
    // TODO: max_size currently only works for CURL transfers
    // TODO: multiple-argument way is deprecated, first parameter is an array now
    public function fetchInstance(array|string $options /* previously: 0: $url , 1: $type = false, 2: $login = false, 3: $pass = false,
                4: $post_query = false, 5: $timeout = 15, 6: $timestamp = 0, 7: $useragent = false, 8: $encoding = false,
                9: $auth_type = "basic" */): array {

        $this->fetch_last_error = '';
        $this->fetch_last_status_code = -1;
        $this->fetch_last_error_content = '';
        $this->fetch_last_content_type = '';
        $this->fetch_last_modified = '';
        $this->fetch_effective_url = '';
        $this->fetch_effective_ip_addr = '';

        if (!is_array($options)) {

            // falling back on compatibility shim
            $option_names = [ "url", "type", "login", "pass", "post_query", "timeout", "last_modified", "useragent", "encoding", "auth_type" ];
            $tmp = [];

            for ($i = 0; $i < func_num_args(); $i++) {
                $tmp[$option_names[$i]] = func_get_arg($i);
            }

            $options = $tmp;

            /*$options = array(
                    "url" => func_get_arg(0),
                    "type" => @func_get_arg(1),
                    "login" => @func_get_arg(2),
                    "pass" => @func_get_arg(3),
                    "post_query" => @func_get_arg(4),
                    "timeout" => @func_get_arg(5),
                    "timestamp" => @func_get_arg(6),
                    "useragent" => @func_get_arg(7),
                    "encoding" => @func_get_arg(8),
                    "auth_type" => @func_get_arg(9),
            ); */
        }

        $url = $options["url"];
        $type = $options["type"] ?? false;
        $login = $options["login"] ?? false;
        $pass = $options["pass"] ?? false;
        $auth_type = $options["auth_type"] ?? "basic";
        $post_query = $options["post_query"] ?? false;
        $timeout = $options["timeout"] ?? 15;
        $last_modified = $options["last_modified"] ?? "";
        $useragent = $options["useragent"] ?? false;
        $followlocation = $options["followlocation"] ?? true;
        $max_size = $options["max_size"] ?? Config::get(Config::MAX_DOWNLOAD_FILE_SIZE); // in bytes
        $http_accept = $options["http_accept"] ?? false;
        $http_referrer = $options["http_referrer"] ?? false;
        $encoding = $options["encoding"] ?? false;

        $url = ltrim($url, ' ');
        $url = str_replace(' ', '%20', $url);

        Debug::log("[UrlFetcher] fetching: $url", Debug::LOG_EXTENDED);

        $url = UrlHelper::validate($url, true);

        if (!$url) {
            $this->fetch_last_error = 'Requested URL failed extended validation.';
            return $this->make_result(null, []);
        }

        Debug::log("[UrlFetcher] validated url: $url", Debug::LOG_EXTENDED);

        $resolve_entries = [];
        /** @var array<string> $resolved_ips addresses resolved (and pinned) for the request host */
        $resolved_ips = [];
        /** @var string $connected_ip address curl reports it actually connected to */
        $connected_ip = '';

        // this skip is needed for integration tests, please don't enable in production
        if (!getenv('IS_INTEGRATION_TESTING')) {
            $url_host = trim((string)parse_url($url, PHP_URL_HOST), '[]');
            $resolved_ips = UrlHelper::resolve_host_ips($url_host);

            $ssrf_error = UrlHelper::ssrf_check_ips($resolved_ips);

            if ($ssrf_error !== '') {
                $this->fetch_last_error = "URL hostname failed SSRF policy check: $ssrf_error";
                return $this->make_result(null, []);
            }

            // pin vetted addresses for the duration of this request, so the addresses we
            // checked and the addresses we actually connect to are the same ones
            // (protection against DNS rebinding)
            $port = (int)parse_url($url, PHP_URL_PORT);

            if (!$port)
                $port = (strtolower((string)parse_url($url, PHP_URL_SCHEME)) === 'https') ? 443 : 80;

            $resolve_entries = array_map(
                fn(string $ip) => sprintf('%s:%d:%s', $url_host, $port, $ip),
                $resolved_ips);
        }

        $req_options = [
            RequestOptions::CONNECT_TIMEOUT => $timeout ?: Config::get(Config::FILE_FETCH_CONNECT_TIMEOUT),
            RequestOptions::TIMEOUT => $timeout ?: Config::get(Config::FILE_FETCH_TIMEOUT),
            RequestOptions::HEADERS => [
                'User-Agent' => $useragent ?: Config::get_user_agent(),
            ],
            'curl' => $resolve_entries ? [\CURLOPT_RESOLVE => $resolve_entries] : [],
            // not part of RequestOptions, but curl/stream/mock handlers all support it:
            // it hands us curl_getinfo(), which contains the address we really connected to
            'on_stats' => function(GuzzleHttp\TransferStats $stats) use (&$connected_ip): void {
                $info = $stats->getHandlerStats();

                if (isset($info['primary_ip']) && is_string($info['primary_ip']))
                    $connected_ip = $info['primary_ip'];
            },
        ];

        if ($followlocation) {
            $req_options[RequestOptions::ALLOW_REDIRECTS] = [
                'max' => 20,
                'track_redirects' => true,
                'on_redirect' => function(RequestInterface $request, ResponseInterface $response, UriInterface $uri) {
                    if (UrlHelper::validate($uri, true) === '') {
                        $this->fetch_effective_url = (string) $uri;
                        throw new GuzzleHttp\Exception\RequestException('URL received during redirection failed extended validation.',
                            $request, $response);
                    }

                    // vet each redirect target host under the SSRF policy as well
                    if (!getenv('IS_INTEGRATION_TESTING')) {
                        $redirect_host = trim((string)parse_url((string)$uri, PHP_URL_HOST), '[]');
                        $ssrf_error = UrlHelper::ssrf_check_host($redirect_host);

                        if ($ssrf_error !== '') {
                            $this->fetch_effective_url = (string) $uri;
                            throw new GuzzleHttp\Exception\RequestException("URL received during redirection failed SSRF policy check: $ssrf_error",
                                $request, $response);
                        }
                    }
                },
            ];
        } else {
            $req_options[RequestOptions::ALLOW_REDIRECTS] = false;
        }

        if ($last_modified && !$post_query)
            $req_options[RequestOptions::HEADERS]['If-Modified-Since'] = $last_modified;

        if ($http_accept)
            $req_options[RequestOptions::HEADERS]['Accept'] = $http_accept;

        if ($encoding)
            $req_options[RequestOptions::HEADERS]['Accept-Encoding'] = $encoding;

        if  ($http_referrer)
            $req_options[RequestOptions::HEADERS]['Referer'] = $http_referrer;

        if ($login && $pass && in_array($auth_type, ['basic', 'digest', 'ntlm'])) {
            // Let Guzzle handle the details for auth types it supports
            $req_options[RequestOptions::AUTH] = [$login, $pass, $auth_type];
        } elseif ($auth_type === 'any') {
            // https://docs.guzzlephp.org/en/stable/faq.html#how-can-i-add-custom-curl-options
            $req_options['curl'][\CURLOPT_HTTPAUTH] = \CURLAUTH_ANY;
            if ($login && $pass)
                $req_options['curl'][\CURLOPT_USERPWD] = "$login:$pass";
        }

        if ($post_query)
            $req_options[RequestOptions::FORM_PARAMS] = $post_query;

        if ($max_size) {
            $req_options[RequestOptions::PROGRESS] = function($download_size, $downloaded, $upload_size, $uploaded) use(&$max_size, $url) {
                //Debug::log("[curl progressfunction] $downloaded $max_size", Debug::$LOG_EXTENDED);

                if ($downloaded > $max_size) {
                    Debug::log("[UrlFetcher] fetch error: max size of $max_size bytes exceeded when downloading $url .  Aborting.", Debug::LOG_VERBOSE);
                    throw new \LengthException("Download exceeded size limit");
                }
            };

            # Alternative/supplement to `progress` checking
            $req_options[RequestOptions::ON_HEADERS] = function(ResponseInterface $response) use(&$max_size, $url) {
                $content_length = $response->getHeaderLine('Content-Length');
                if ($content_length > $max_size) {
                    Debug::log("[UrlFetcher] fetch error: server indicated (via 'Content-Length: {$content_length}') max size of $max_size bytes " .
                            "would be exceeded when downloading $url .  Aborting.", Debug::LOG_VERBOSE);
                        throw new \LengthException("Server sent 'Content-Length' exceeding download limit");
                }
            };
        }

        $client = $this->get_client();

        try {
            $response = $client->request($post_query ? 'POST' : 'GET', $url, $req_options);
        } catch (\LengthException $ex) {
            // Either 'Content-Length' indicated the download limit would be exceeded, or the transfer actually exceeded the download limit.
            $this->fetch_last_error = $ex->getMessage();
            return $this->make_result(null, []);
        } catch (GuzzleException $ex) {
            $this->fetch_last_error = $ex->getMessage();

            // check if Guzzle wrapped \LengthException which it apparently might do if using curl
            $previous = $ex->getPrevious();

            if ($previous instanceof \LengthException) {
                $this->fetch_last_error = $previous->getMessage();
                return $this->make_result(null, []);
            }

            if ($ex instanceof RequestException) {
                if ($ex instanceof GuzzleHttp\Exception\BadResponseException) {
                    // 4xx or 5xx
                    $this->fetch_last_status_code = $ex->getResponse()->getStatusCode();

                    // If credentials were provided and we got a 403 back, retry once with auth type 'any'
                    // to attempt compatibility with unusual configurations.
                    if ($login && $pass && $this->fetch_last_status_code === 403 && $auth_type !== 'any') {
                        $options['auth_type'] = 'any';
                        return $this->fetchInstance($options);
                    }

                    $this->fetch_last_content_type = $ex->getResponse()->getHeaderLine('content-type');

                    if ($type && !str_contains($this->fetch_last_content_type, "$type"))
                        $this->fetch_last_error_content = (string) $ex->getResponse()->getBody();

                    // Capture headers from error responses (4xx/5xx)
                    $errorHeaders = $this->responseHeaders($ex->getResponse());
                } elseif (array_key_exists('errno', $ex->getHandlerContext())) {
                    $errno = (int) $ex->getHandlerContext()['errno'];

                    // By default, all supported encoding types are sent via `Accept-Encoding` and decoding of
                    // responses with `Content-Encoding` is automatically attempted.  If this fails, we do a
                    // single retry with `Accept-Encoding: none` to try and force an unencoded response.
                    if (($errno === \CURLE_WRITE_ERROR || $errno === \CURLE_BAD_CONTENT_ENCODING) &&
                        $ex->getRequest()->getHeaderLine('accept-encoding') !== 'none') {
                        $options['encoding'] = 'none';
                        return $this->fetchInstance($options);
                    }
                }
            }

            return $this->make_result(null, $errorHeaders ?? []);
        }

        // Keep setting expected 'fetch_last_status_code' and 'fetch_last_error' values
        $this->fetch_last_status_code = $response->getStatusCode();
        $this->fetch_last_error = "HTTP/{$response->getProtocolVersion()} {$response->getStatusCode()} {$response->getReasonPhrase()}";
        $this->fetch_last_modified = $response->getHeaderLine('last-modified');
        $this->fetch_last_content_type = $response->getHeaderLine('content-type');

        // If a history header value doesn't exist there was no redirection and the original URL is fine.
        $history_header = $response->getHeader(RedirectMiddleware::HISTORY_HEADER);
        $this->fetch_effective_url = $history_header ? end($history_header) : $url;

        // This shouldn't be necessary given the checks that occur during potential redirects, but we'll do it anyway.
        if (UrlHelper::validate($this->fetch_effective_url, true) === '') {
            $this->fetch_last_error = "URL received after redirection failed extended validation.";
            return $this->make_result(null, $this->responseHeaders($response));
        }

        $this->fetch_effective_ip_addr = self::effective_ip_addr($connected_ip, $url, $this->fetch_effective_url, $resolved_ips);

        // this skip is needed for integration tests, please don't enable in production
        if (!getenv('IS_INTEGRATION_TESTING')) {
            if (!$this->fetch_effective_ip_addr || str_starts_with($this->fetch_effective_ip_addr, '127.')) {
                $this->fetch_last_error = 'URL hostname received after redirection failed to resolve or resolved to a loopback address (' .
                    $this->fetch_effective_ip_addr . ')';
                return $this->make_result(null, $this->responseHeaders($response));
            }

            $ssrf_error = UrlHelper::ssrf_check_host(trim((string)parse_url($this->fetch_effective_url, PHP_URL_HOST), '[]'));

            if ($ssrf_error !== '') {
                $this->fetch_last_error = "URL hostname received after redirection failed SSRF policy check: $ssrf_error";
                return $this->make_result(null, $this->responseHeaders($response));
            }
        }

        $body = (string) $response->getBody();

        if (!$body) {
            $this->fetch_last_error = 'Successful response, but no content was received.';
            return $this->make_result(null, $this->responseHeaders($response));
        }

        return $this->make_result($body, $this->responseHeaders($response));
    }

    /**
     * Which address served the response.
     *
     * curl already reports the address it connected to.  If that is not available, reuse the
     * addresses which were resolved (and pinned with CURLOPT_RESOLVE) for the request host
     * instead of running a second DNS lookup, which may answer differently than the connection
     * did and returns nothing useful for IPv6-only hosts.  Only a redirect to a different host
     * needs a fresh lookup.
     *
     * @param string $connected_ip primary_ip reported by curl, empty when unknown
     * @param array<string> $resolved_ips addresses resolved for the request host
     */
    static function effective_ip_addr(string $connected_ip, string $request_url, string $effective_url, array $resolved_ips): string {
        if ($connected_ip !== '') {
            return $connected_ip;
        }

        $request_host = trim((string) parse_url($request_url, PHP_URL_HOST), '[]');
        $effective_host = trim((string) parse_url($effective_url, PHP_URL_HOST), '[]');

        if ($request_host === $effective_host) {
            return $resolved_ips[0] ?? '';
        }

        // a redirect moved us to another host, resolve it (A and AAAA records, unlike gethostbyname())
        return UrlHelper::resolve_host_ips($effective_host)[0] ?? '';
    }

    /**
     * @param array<string, string> $headers
     * @return array{0: ?string, 1: FetchResult}
     */
    private function make_result(?string $body, array $headers = []): array {
        $result = new FetchResult(
            error: $this->fetch_last_error,
            statusCode: $this->fetch_last_status_code,
            errorContent: $this->fetch_last_error_content,
            contentType: $this->fetch_last_content_type,
            lastModified: $this->fetch_last_modified,
            effectiveUrl: $this->fetch_effective_url,
            effectiveIpAddr: $this->fetch_effective_ip_addr,
            headers: $headers,
        );
        return [$body, $result];
    }

    /**
     * Convert Guzzle response headers to a flat associative array.
     * Header names are lowercased; multi-value headers are joined with ', '.
     * @return array<string, string>
     */
    private function responseHeaders(ResponseInterface $response): array {
        $headers = [];
        foreach ($response->getHeaders() as $name => $values) {
            $headers[strtolower($name)] = implode(', ', $values);
        }
        return $headers;
    }

    // --- getters for BC (used by deprecated UrlHelper::fetch) ---

    public function getFetchLastError(): string { return $this->fetch_last_error; }
    public function getFetchLastStatusCode(): int { return $this->fetch_last_status_code; }
    public function getFetchLastErrorContent(): string { return $this->fetch_last_error_content; }
    public function getFetchLastContentType(): string { return $this->fetch_last_content_type; }
    public function getFetchLastModified(): string { return $this->fetch_last_modified; }
    public function getFetchEffectiveUrl(): string { return $this->fetch_effective_url; }
    public function getFetchEffectiveIpAddr(): string { return $this->fetch_effective_ip_addr; }
}
