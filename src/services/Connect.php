<?php

namespace bloolab\blootrue\services;

use Craft;
use craft\db\Query;
use craft\helpers\App;
use yii\base\Component;

/**
 * The BlooTrue account this site is connected to, the same way the WordPress
 * plugin connects (BlooTrue site connections): the owner approves this site
 * on app.blootrue.com/connect/craft, the browser comes back to this plugin's
 * return action with a single-use code, and the site trades it, server to
 * server, for a token that can only list the account's widgets.
 *
 * Kept in the plugin's own table ({{%blootrue_state}}), never in plugin
 * settings: those go to project config, which sites commit to git.
 */
class Connect extends Component
{
    public const VERSION = '1.1.0';
    public const PLATFORM = 'craft';
    public const TABLE = '{{%blootrue_state}}';
    private const TTL = 300;

    /** The API origin; the BLOOTRUE_API environment variable is for a test stub only. */
    public static function api(): string
    {
        $o = (string)(App::env('BLOOTRUE_API') ?? '');
        return rtrim($o !== '' ? $o : 'https://api.blootrue.com', '/');
    }

    public static function app(): string
    {
        return 'https://app.blootrue.com';
    }

    private function get(string $key): mixed
    {
        $v = (new Query())->select(['value'])->from(self::TABLE)->where(['key' => $key])->scalar();
        return is_string($v) ? json_decode($v, true) : null;
    }

    private function set(string $key, mixed $value): void
    {
        $db = Craft::$app->getDb();
        $db->createCommand()->delete(self::TABLE, ['key' => $key])->execute();
        if ($value !== null) {
            $db->createCommand()->insert(self::TABLE, ['key' => $key, 'value' => json_encode($value)])->execute();
        }
    }

    /** ['token', 'name', 'plan', 'connected'] or null. */
    public function connection(): ?array
    {
        $c = $this->get('connection');
        return (is_array($c) && is_string($c['token'] ?? null) && $c['token'] !== '') ? $c : null;
    }

    /** Trade the code: ['ok' => bool, 'message' => string]. */
    public function exchange(string $code, string $site): array
    {
        $res = $this->call('POST', '/token', ['code' => $code, 'site' => $site, 'platform' => self::PLATFORM]);
        if ($res['status'] !== 200 || !is_string($res['body']['token'] ?? null) || $res['body']['token'] === '') {
            $msg = is_string($res['body']['message'] ?? null) ? $res['body']['message'] : 'BlooTrue could not finish connecting. Try again.';
            return ['ok' => false, 'message' => mb_substr($msg, 0, 300)];
        }
        $account = is_array($res['body']['account'] ?? null) ? $res['body']['account'] : [];
        $this->set('connection', [
            'token' => $res['body']['token'],
            'name' => mb_substr((string)($account['name'] ?? ''), 0, 200),
            'plan' => mb_substr((string)($account['plan'] ?? ''), 0, 60),
            'connected' => time(),
        ]);
        $this->set('widgets', null);
        $this->report('activated');
        return ['ok' => true, 'message' => ''];
    }

    /** The account's widgets, cached five minutes: [['id','type','name','source']]. */
    public function widgets(bool $refresh = false): array
    {
        $conn = $this->connection();
        if (!$conn) {
            return [];
        }
        $cache = $this->get('widgets');
        if (!$refresh && is_array($cache) && (int)($cache['at'] ?? 0) > time() - self::TTL && is_array($cache['list'] ?? null)) {
            return $cache['list'];
        }
        $res = $this->call('GET', '/widgets', null, $conn['token']);
        if ($res['status'] === 401) {
            $this->forget();
            return [];
        }
        $list = [];
        foreach (is_array($res['body']['widgets'] ?? null) ? $res['body']['widgets'] : [] as $w) {
            if (!is_array($w) || !is_string($w['id'] ?? null) || !preg_match('~^[A-Za-z0-9_-]{6,40}$~', $w['id'])) {
                continue;
            }
            $list[] = [
                'id' => $w['id'],
                'type' => in_array($w['type'] ?? '', ['reviews', 'showcase', 'photo-quote', 'video-reviews'], true) ? $w['type'] : 'reviews',
                'name' => mb_substr((string)($w['name'] ?? 'Widget'), 0, 120),
                'source' => is_string($w['source'] ?? null) ? $w['source'] : '',
            ];
        }
        if ($res['status'] === 200) {
            $this->set('widgets', ['at' => time(), 'list' => $list]);
        }
        return $list;
    }

    /** A widget's saved form: its mount class, which Embed::parse reads. */
    public static function key(array $w): string
    {
        return 'blootrue-' . ($w['type'] === 'reviews' ? 'widget' : $w['type']) . '-' . $w['id'];
    }

    /** A picked value, only if it is in the account's list right now. */
    public function picked(string $value): ?string
    {
        foreach ($this->widgets() as $w) {
            if (self::key($w) === $value) {
                return $value;
            }
        }
        return null;
    }

    /** Tell BlooTrue (best effort), then forget the token. */
    public function disconnect(): void
    {
        $conn = $this->connection();
        if ($conn) {
            $this->call('DELETE', '/me', null, $conn['token']);
        }
        $this->forget();
    }

    /** activated / deactivated / uninstalled, so BlooTrue's install counts are real. */
    public function report(string $event): void
    {
        $conn = $this->connection();
        if ($conn && in_array($event, ['activated', 'deactivated', 'uninstalled'], true)) {
            $this->call('POST', '/me/events', ['event' => $event, 'version' => self::VERSION], $conn['token']);
        }
    }

    private function forget(): void
    {
        $this->set('connection', null);
        $this->set('widgets', null);
    }

    /** One call to /api/site-connections. Never throws; 10 s. */
    private function call(string $method, string $path, ?array $json, ?string $token = null): array
    {
        $opts = ['timeout' => 10, 'connect_timeout' => 3, 'http_errors' => false, 'headers' => ['Accept' => 'application/json', 'User-Agent' => 'BlooTrue-Craft/' . self::VERSION]];
        if ($json !== null) {
            $opts['json'] = $json;
        }
        if ($token !== null) {
            $opts['headers']['Authorization'] = 'Bearer ' . $token;
        }
        try {
            $r = Craft::createGuzzleClient()->request($method, self::api() . '/api/site-connections' . $path, $opts);
            $body = json_decode((string)$r->getBody(), true);
            return ['status' => $r->getStatusCode(), 'body' => is_array($body) ? $body : []];
        } catch (\Throwable) {
            return ['status' => 0, 'body' => []];
        }
    }
}
