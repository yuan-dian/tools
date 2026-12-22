<?php
// +----------------------------------------------------------------------
// |
// +----------------------------------------------------------------------
// | @copyright (c) 原点 All rights reserved.
// +----------------------------------------------------------------------
// | Author: 原点 <467490186@qq.com>
// +----------------------------------------------------------------------
// | Date: 2026/5/20
// +----------------------------------------------------------------------

declare (strict_types=1);

namespace yuandian\Tools\feign;

class Feign
{
    private static array $staticMap = [];
    private static ResponseMapping $responseMapping;
    private static ?\Closure $serviceResolver = null;
    private static int $counter = 0;

    /**
     * 设置默认远程响应格式
     */
    public static function setResponseMapping(ResponseMapping $mapping): void
    {
        self::$responseMapping = $mapping;
    }

    /**
     * 设置服务解析器（Nacos 动态服务发现）
     * @param \Closure $resolver function(string $serviceName): ?array
     *   返回格式: ['ip' => '192.168.1.100', 'port' => 8081] 或 null
     */
    public static function setServiceResolver(\Closure $resolver): void
    {
        self::$serviceResolver = $resolver;
    }

    /**
     * 静态注册（不走 Nacos 时用）
     */
    public static function registerService(string $name, string $url): void
    {
        self::$staticMap[$name] = rtrim($url, '/');
    }

    /**
     * 负载均衡：轮询选择实例
     * @param array $instances 服务实例列表，每个元素包含 ip 和 port
     */
    public static function balanceSelect(array $instances): array
    {
        if (empty($instances)) {
            throw new \RuntimeException('无可用服务实例');
        }
        self::$counter = (self::$counter + 1) % count($instances);
        return $instances[self::$counter];
    }

    /**
     * 创建代理客户端
     *
     * @template T
     * @param class-string<T> $interfaceClass
     * @return T
     */
    public static function create(string $interfaceClass): object
    {
        return new FeignProxy(
            interfaceClass: $interfaceClass,
            responseMapping: self::$responseMapping ?? new ResponseMapping(),
            staticMap: self::$staticMap,
            serviceResolver: self::$serviceResolver,
        );
    }
}