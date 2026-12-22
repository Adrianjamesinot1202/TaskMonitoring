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

// File uploads and Supabase Storage

/** Validate a PHP upload using the calling module's description, size and extension/MIME restrictions. */
function app_validate_upload(array $file, array $rules): array
{
    $description = $rules['description'];
    $maxMB = $rules['max_mb'];
    $extensions = $rules['accept_extensions'];
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new AppValidationException($description . ' exceeds the upload size limit.');
    }
    if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
        || !is_uploaded_file($file['tmp_name']) || !is_string($file['name'] ?? null)) {
        throw new AppValidationException('Unable to upload ' . $description . '. Choose the file again.');
    }

    $size = filesize($file['tmp_name']);
    if ($size === false || $size === 0 || $size > $maxMB * 1024 * 1024) {
        throw new AppValidationException($description . ' must be between 1 byte and ' . $maxMB . ' MB.');
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($extensions[$extension]) || !in_array($mime, $extensions[$extension], true)) {
        throw new AppValidationException($description . ' must be one of these file types: ' . implode(', ', array_keys($extensions)) . '.');
    }

    if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
        $image = @getimagesize($file['tmp_name']);
        if (!$image || $image['mime'] !== $mime) {
            throw new AppValidationException($description . ' is not a valid image.');
        }
        if (isset($rules['max_image_pixels']) && $image[0] * $image[1] > $rules['max_image_pixels']) {
            throw new AppValidationException($description . ' has dimensions that are too large.');
        }
    }

    return ['extension' => $extension, 'mime' => $mime, 'size' => $size];
}

/** Send an authenticated request to a fixed Storage bucket and object path. */
function app_storage_request(string $method, string $bucket, string $path, string $token, ?string $mime = null, ?string $file = null): array
{
    require_once __DIR__ . '/config/connection.php';
    [$projectURL, $key] = task_monitoring_supabase_api_settings();
    if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $bucket)
        || !preg_match('~^[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_.-]+)+$~D', $path)
        || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $path)) {
        throw new RuntimeException('Invalid storage object path.');
    }

    $route = $method === 'GET' ? '/object/authenticated/' : '/object/';
    $object = implode('/', array_map('rawurlencode', explode('/', $path)));
    $url = $projectURL . '/storage/v1' . $route . rawurlencode($bucket) . '/' . $object;
    $headers = ['apikey: ' . $key, 'Authorization: Bearer ' . $token];
    $request = curl_init($url);

    $options = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 45,
    ];
    $stream = null;

    if ($file !== null) {
        $stream = fopen($file, 'rb');
        if (!$stream) {
            curl_close($request);
            throw new RuntimeException('Unable to read the uploaded file.');
        }
        $headers[] = 'Content-Type: ' . $mime;
        $headers[] = 'x-upsert: false';
        $options[CURLOPT_UPLOAD] = true;
        $options[CURLOPT_INFILE] = $stream;
        $options[CURLOPT_INFILESIZE] = filesize($file);
    }

    try {
        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($request, $options);
        $body = curl_exec($request);
        $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
        $type = curl_getinfo($request, CURLINFO_CONTENT_TYPE);

        if ($body === false || $status < 200 || $status >= 300) {
            throw new RuntimeException('Supabase Storage request failed (HTTP ' . $status . ').');
        }

        return ['body' => $body, 'mime' => $type];
    } finally {
        if (is_resource($stream)) {
            fclose($stream);
        }
        curl_close($request);
    }
}

/** Upload one validated file with a generated filename; return its permanent Storage object path. */
function app_upload_file(array $file, string $bucket, string $folder, string $token, array $rules): array
{
    $validated = app_validate_upload($file, $rules);
    $path = $folder . '/' . bin2hex(random_bytes(16)) . '.' . $validated['extension'];
    try {
        app_storage_request('POST', $bucket, $path, $token, $validated['mime'], $file['tmp_name']);
    } catch (Throwable $e) {
        // A timed-out upload may have completed remotely. Try to remove its unique object.
        try {
            app_delete_uploaded_file($bucket, $path, $token);
        } catch (Throwable $cleanupError) {
            error_log('Unable to clean up an unsuccessful upload.');
        }
        throw $e;
    }

    return [
        'path' => $path,
        'mime' => $validated['mime'],
        'size' => $validated['size'],
        'original_name' => basename($file['name']),
    ];
}

/** Delete a previously uploaded object after the caller has committed its database change. */
function app_delete_uploaded_file(string $bucket, string $path, string $token): void
{
    app_storage_request('DELETE', $bucket, $path, $token);
}
