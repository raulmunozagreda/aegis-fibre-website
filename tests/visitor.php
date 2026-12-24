<?php
// Used by the tests that make the whole trip against the real database.

declare(strict_types=1);

// A browser: keeps its cookies and the last token it has seen.
final class Visitor
{
    public int $status;
    public string $location;
    public string $html;
    private string $token = '';
    private CurlHandle $curl;

    public function __construct()
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 20]);
    }

    public function get(string $path): self
    {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        return $this->send($path);
    }

    public function post(string $path, array $data, ?string $token = null): self
    {
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($data + ['csrf' => $token ?? $this->token]));
        return $this->send($path);
    }

    private function send(string $path): self
    {
        curl_setopt($this->curl, CURLOPT_URL, URL . $path);
        $this->html = (string) curl_exec($this->curl);
        $this->status = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->location = str_replace(URL, '', (string) curl_getinfo($this->curl, CURLINFO_REDIRECT_URL));
        if (preg_match('/name="csrf" value="(\w+)"/', $this->html, $found)) {
            $this->token = $found[1];
        }
        return $this;
    }

    public function sessionId(): string
    {
        return implode(' ', curl_getinfo($this->curl, CURLINFO_COOKIELIST));
    }
}
