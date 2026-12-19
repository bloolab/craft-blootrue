<?php

namespace bloolab\blootrue\controllers;

use bloolab\blootrue\Plugin;
use bloolab\blootrue\services\Connect;
use Craft;
use craft\helpers\UrlHelper;
use craft\web\Controller;
use yii\web\Response;

/**
 * Connect like the WordPress plugin. Admins only. start / disconnect /
 * refresh are POST with Craft's CSRF token; return is where BlooTrue sends
 * the browser back with ?code&state.
 */
class ConnectController extends Controller
{
    private function back(): Response
    {
        return $this->redirect(UrlHelper::cpUrl('settings/plugins/blootrue'));
    }

    public function actionStart(): Response
    {
        $this->requirePostRequest();
        $this->requireAdmin(false);
        $state = bin2hex(random_bytes(16));
        Craft::$app->getSession()->set('blootrue_state', ['v' => $state, 'exp' => time() + 1800]);
        return $this->redirect(Connect::app() . '/connect/' . Connect::PLATFORM . '?' . http_build_query([
            'site' => UrlHelper::baseSiteUrl(),
            'return' => UrlHelper::actionUrl('blootrue/connect/return'),
            'state' => $state,
            'utm_source' => 'craft',
            'utm_medium' => 'plugin',
            'utm_campaign' => 'connect',
        ]));
    }

    public function actionReturn(): Response
    {
        $this->requireAdmin(false);
        $session = Craft::$app->getSession();
        $saved = $session->get('blootrue_state');
        $session->remove('blootrue_state');
        $req = Craft::$app->getRequest();
        $state = (string)$req->getQueryParam('state', '');
        // The state is a secret only this admin's session holds: a forged link can't connect another account.
        if (!is_array($saved) || empty($saved['v']) || (int)$saved['exp'] < time() || !hash_equals((string)$saved['v'], $state)) {
            $session->setError('That connect attempt expired. Click Connect BlooTrue again.');
        } elseif ($req->getQueryParam('error')) {
            $session->setNotice('Connecting was cancelled.');
        } else {
            $out = Plugin::getInstance()->connect->exchange((string)$req->getQueryParam('code', ''), UrlHelper::baseSiteUrl());
            $out['ok'] ? $session->setNotice('Connected. Pick your widget in any BlooTrue Widget field.') : $session->setError($out['message']);
        }
        return $this->back();
    }

    public function actionDisconnect(): Response
    {
        $this->requirePostRequest();
        $this->requireAdmin(false);
        Plugin::getInstance()->connect->disconnect();
        Craft::$app->getSession()->setNotice('Disconnected. Widgets already on your pages keep showing.');
        return $this->back();
    }

    public function actionRefresh(): Response
    {
        $this->requirePostRequest();
        $this->requireAdmin(false);
        Plugin::getInstance()->connect->widgets(true);
        Craft::$app->getSession()->setNotice('Widget list refreshed.');
        return $this->back();
    }
}
