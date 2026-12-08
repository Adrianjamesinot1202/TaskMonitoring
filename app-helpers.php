<?php
declare(strict_types=1);

if (
    isset($_SERVER['SCRIPT_FILENAME'])
    && realpath((string)$_SERVER['SCRIPT_FILENAME']) === __FILE__
) {
    http_response_code(404);
    exit;
}

/**
 * Send a standard success, warning, or error response as JSON for AJAX/CRUD requests.
 * Include optional result data, field errors, a title, and action text when provided.
 * Roll back any active transaction on $conn; commit successful writes before calling.
 * The supplied $code is an application code, not the HTTP response status.
 * End the PHP request after sending JSON so no extra output follows the response.
 */
function app_json_response(
    int|string $code,
    string $status,
    string $msg,
    ?PDO $conn = null,
    mixed $data = null,
    ?array $field_errors = null,
    ?string $title = null,
    ?string $actionText = null
): void {
    if ($conn instanceof PDO && $conn->inTransaction()) {
        $conn->rollBack();
    }

    $response = [
        'code' => $code,
        'status' => $status,
        'msg' => $msg,
    ];

    if ($data !== null) {
        $response['data'] = $data;
    }

    if ($field_errors !== null) {
        $response['fields'] = $field_errors;
    }

    if ($title !== null) {
        $response['title'] = $title;
    }

    if ($actionText !== null) {
        $response['actionText'] = $actionText;
    }

    header('Content-Type: application/json; charset=utf-8');

    try {
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        http_response_code(500);
        echo json_encode([
            'code' => 500,
            'status' => 'error',
            'msg' => 'Unable to prepare the server response.',
        ]);
    }

    exit;
}

/** Represent an expected validation or business-rule failure that is safe to show to the user. */
class AppValidationException extends RuntimeException
{
    public array $fieldErrors;

    /** Create a business-rule exception without exposing internal database errors. */
    public function __construct(string $message, array $fieldErrors = [])
    {
        parent::__construct($message);
        $this->fieldErrors = $fieldErrors;
    }
}

/** Trim, strip backslashes, and HTML-escape incoming text or arrays per the coding guide. */
function sanitize_input(mixed $inp): mixed
{
    if (is_array($inp)) {
        return array_map('sanitize_input', $inp);
    }

    return is_string($inp) ? htmlspecialchars(stripslashes(trim($inp)), ENT_QUOTES, 'UTF-8') : $inp;
}

/** Decode nested entities, then escape for HTML unless raw text is explicitly requested. */
function normalize_html_entities(
    mixed $data,
    bool $raw = false,
    int $maxLoops = 10
): mixed
{
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = normalize_html_entities($value, $raw, $maxLoops);
        }
        return $data;
    }

    if (!is_string($data)) {
        return $data;
    }

    for ($loop = 0; $loop < $maxLoops; $loop++) {
        $decoded = html_entity_decode($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($decoded === $data) {
            break;
        }
        $data = $decoded;
    }

    return $raw ? $data : htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Send expected validation failures as warnings with optional field errors.
 * Log unexpected exceptions and return a generic error without exposing server details.
 * app_json_response() rolls back an active transaction before ending the request.
 */
function app_handle_exception(Throwable $exception, ?PDO $connection = null): void
{
    if ($exception instanceof AppValidationException) {
        app_json_response(
            422,
            'warning',
            $exception->getMessage(),
            $connection,
            null,
            $exception->fieldErrors ?: null
        );
    }

    error_log('[' . get_class($exception) . '] ' . $exception->getMessage());
    http_response_code(500);

    app_json_response(
        500,
        'error',
        'Unable to complete the request. Please try again.',
        $connection
    );
}
