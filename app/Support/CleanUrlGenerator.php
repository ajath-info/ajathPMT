<?php

namespace App\Support;

use Illuminate\Routing\Route;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Arr;

class CleanUrlGenerator extends UrlGenerator
{
    public function route($name, $parameters = [], $absolute = true)
    {
        $params = Arr::wrap($parameters);

        // Strip legacy current_user_id from login-option URL
        if ($name === 'my.login_option' && array_key_exists('current_user_id', $params)) {
            unset($params['current_user_id']);
            return parent::route($name, $params, $absolute);
        }

        // Redirect query-heavy route calls to their clean path equivalents automatically
        if ($name === 'my.activity') {
            if (($params['scope'] ?? null) === 'all' && $this->routes->hasNamedRoute('my.activity.all')) {
                unset($params['scope']);
                return parent::route('my.activity.all', $params, $absolute);
            }
            if (!empty($params['user_id']) && $this->routes->hasNamedRoute('my.activity.user')) {
                $uid = $params['user_id'];
                unset($params['user_id']);
                $params['userId'] = Slugger::userSlug($uid);
                return parent::route('my.activity.user', $params, $absolute);
            }
        }

        if ($name === 'my.tasks' && !empty($params['user_id']) && $this->routes->hasNamedRoute('my.tasks.user')) {
            $uid = $params['user_id'];
            unset($params['user_id']);
            $params['userId'] = Slugger::userSlug($uid);
            return parent::route('my.tasks.user', $params, $absolute);
        }

        if ($name === 'projects.discussions' && !empty($params['new']) && $this->routes->hasNamedRoute('projects.discussions.new')) {
            $params = $this->normalizeProjectIdParam($params);
            unset($params['new']);
            return parent::route('projects.discussions.new', $params, $absolute);
        }

        if ($name === 'projects.tasks' && !empty($params['list']) && $this->routes->hasNamedRoute('projects.tasks.list')) {
            $params = $this->normalizeProjectIdParam($params);
            $listSlug = Slugger::clean((string) $params['list'], 'list');
            unset($params['list']);
            $params['listSlug'] = $listSlug;
            return parent::route('projects.tasks.list', $params, $absolute);
        }

        if ($name === 'projects.docs') {
            if (($params['view'] ?? null) === 'root' && $this->routes->hasNamedRoute('projects.docs.root')) {
                $params = $this->normalizeProjectIdParam($params);
                unset($params['view']);
                return parent::route('projects.docs.root', $params, $absolute);
            }
            if (!empty($params['doc_id']) && $this->routes->hasNamedRoute('projects.docs.item')) {
                $params = $this->normalizeProjectIdParam($params);
                $docSlug = Slugger::documentSlug($params['doc_id']);
                unset($params['doc_id']);
                $params['docId'] = $docSlug;
                return parent::route('projects.docs.item', $params, $absolute);
            }
            if (!empty($params['folder'])) {
                $params = $this->normalizeProjectIdParam($params);
                $folderSlug = Slugger::clean((string) $params['folder'], 'folder');
                $fileName = $params['file'] ?? null;
                unset($params['folder'], $params['file']);
                $params['folderSlug'] = $folderSlug;
                if (!empty($fileName) && $this->routes->hasNamedRoute('projects.docs.file')) {
                    $params['fileSlug'] = Slugger::clean((string) $fileName, 'file');
                    return parent::route('projects.docs.file', $params, $absolute);
                }
                if ($this->routes->hasNamedRoute('projects.docs.folder')) {
                    return parent::route('projects.docs.folder', $params, $absolute);
                }
            }
        }

        return parent::route($name, $parameters, $absolute);
    }

    public function toRoute($route, $parameters, $absolute)
    {
        $rewritten = $this->rewriteRouteParameters($route, $parameters);

        return parent::toRoute($route, $rewritten, $absolute);
    }

    private function normalizeProjectIdParam(array $params): array
    {
        if (!array_key_exists('id', $params) && array_key_exists(0, $params)) {
            $params['id'] = $params[0];
            unset($params[0]);
        }

        return $params;
    }

    private function rewriteRouteParameters(Route $route, mixed $parameters): mixed
    {
        $paramNames = $route->parameterNames();
        if (empty($paramNames)) {
            return $parameters;
        }

        $routeName = (string) ($route->getName() ?? '');
        $uri = (string) $route->uri();

        $params = Arr::wrap($parameters);

        // Rewrite keyed OR positional parameters (including mixed associative + positional arrays)
        $posIdx = 0;
        foreach ($paramNames as $pName) {
            if (array_key_exists($pName, $params)) {
                $params[$pName] = $this->encodeParam($pName, $params[$pName], $routeName, $uri);
            } elseif (array_key_exists($posIdx, $params)) {
                $params[$posIdx] = $this->encodeParam($pName, $params[$posIdx], $routeName, $uri);
                $posIdx++;
            }
        }

        return $params;
    }

    private function encodeParam(string $paramName, mixed $value, string $routeName, string $uri): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if ($paramName === 'projectId' || ($paramName === 'id' && (str_starts_with($routeName, 'projects.') || str_starts_with($uri, 'projects/')))) {
            return Slugger::projectSlug($value);
        }

        if ($paramName === 'discId') {
            return Slugger::discussionSlug($value);
        }

        if ($paramName === 'taskId') {
            return Slugger::taskSlug($value);
        }

        if ($paramName === 'docId') {
            return Slugger::documentSlug($value);
        }

        if ($paramName === 'userId' || $paramName === 'user') {
            return Slugger::userSlug($value);
        }

        if ($paramName === 'id' && ($routeName === 'switch-org' || str_starts_with($uri, 'switch-org/'))) {
            return Slugger::orgSlug($value);
        }

        if ($paramName === 'id' && ($routeName === 'templates.show' || str_starts_with($uri, 'templates/'))) {
            return Slugger::templateSlug($value);
        }

        if ($paramName === 'listSlug') {
            return Slugger::clean((string) $value, 'list');
        }

        if ($paramName === 'folderSlug') {
            return Slugger::clean((string) $value, 'folder');
        }

        if ($paramName === 'fileSlug') {
            return Slugger::clean((string) $value, 'file');
        }

        return $value;
    }
}
