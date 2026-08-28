<?php

declare(strict_types=1);

namespace app\middlewares;

use app\helpers\Helper;
use app\services\www\UserService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Rancoud\Application\Application;
use Rancoud\Session\Session;

class SoloModeMiddleware implements MiddlewareInterface
{
    /**
     * @throws \Exception
     * @throws \Rancoud\Application\ApplicationException
     * @throws \Rancoud\Database\DatabaseException
     * @throws \Rancoud\Environment\EnvironmentException
     * @throws \Rancoud\Model\ModelException
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!Helper::isSoloMode()) {
            return $handler->handle($request);
        }

        $soloUserID = (int) Application::getConfig()->get('SOLO_USER_ID', 0);
        if ($soloUserID <= 0) {
            return $handler->handle($request);
        }

        $anonymousID = (int) Application::getConfig()->get('ANONYMOUS_ID');
        if ($soloUserID === $anonymousID) {
            return $handler->handle($request);
        }

        if ((int) Session::get('userID') === $soloUserID) {
            return $handler->handle($request);
        }

        $userInfos = UserService::getInfosForSession($soloUserID);
        if ($userInfos === null) {
            return $handler->handle($request);
        }

        Session::setUserIdForDatabase($soloUserID);
        Session::set('userID', $soloUserID);
        Session::set('username', $userInfos['username']);
        Session::set('grade', $userInfos['grade']);
        Session::set('slug', $userInfos['slug']);

        return $handler->handle($request);
    }
}
