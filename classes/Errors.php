<?php
class Errors {
    const E_SUCCESS = "E_SUCCESS";
    const E_UNAUTHORIZED = "E_UNAUTHORIZED";
    const E_UNKNOWN_METHOD = "E_UNKNOWN_METHOD";
    const E_UNKNOWN_PLUGIN = "E_UNKNOWN_PLUGIN";
    const E_SCHEMA_MISMATCH = "E_SCHEMA_MISMATCH";
    const E_URL_SCHEME_MISMATCH = "E_URL_SCHEME_MISMATCH";
    const E_INVALID_REQUEST = "E_INVALID_REQUEST";
    const E_REQUEST_FAILED = "E_REQUEST_FAILED";
    const E_FORBIDDEN = "E_FORBIDDEN";

    /**
     * Map an error code to its corresponding HTTP status code.
     *
     * @param string $code Error code (one of the E_* constants)
     * @return int HTTP status code
     */
    static function http_status(string $code): int {
        return match ($code) {
            self::E_UNAUTHORIZED    => 401,
            self::E_FORBIDDEN       => 403,
            self::E_UNKNOWN_METHOD  => 404,
            self::E_SCHEMA_MISMATCH => 503,
            self::E_INVALID_REQUEST => 400,
            self::E_REQUEST_FAILED  => 400,
            default                 => 500,
        };
    }

    /**
     * @param Errors::E_* $code
     * @param array<string, string> $params
     */
    /**
     * @param array<string, mixed> $params
     * @return array{error: array{code: string, params: array<string, mixed>}}
     */
    static function to_array(string $code, array $params = []): array {
        return ["error" => ["code" => $code, "params" => $params]];
    }

    static function libxml_last_error() : string {
        $error = libxml_get_last_error();
        $error_formatted = "";

        if ($error) {
            foreach (libxml_get_errors() as $error) {
                if ($error->level == LIBXML_ERR_FATAL) {
                    // currently only the first error is reported
                    $error_formatted = self::format_libxml_error($error);
                    break;
                }
            }
        }

        return UConverter::transcode($error_formatted, 'UTF-8', 'UTF-8');
    }

    static function format_libxml_error(LibXMLError $error) : string {
        return sprintf("LibXML error %s at line %d (column %d): %s",
            $error->code, $error->line, $error->column,
            $error->message);
    }
}
