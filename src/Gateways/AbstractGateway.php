<?php

namespace BaiGe\MonthPay\Gateways;

use BaiGe\MonthPay\Log\LogService;

abstract class AbstractGateway
{
    protected $config;
    protected $log;

    public function __construct(string $channel, array $config, string $logPath)
    {
        $this->config = $config;
        $this->log = new LogService($channel, $logPath);
    }

    protected function logExchange(string $action, $request, $response, string $requestTime): void
    {
        try {
            $format = static function ($value): string {
                return is_array($value)
                    ? json_encode($value, 256 | JSON_INVALID_UTF8_SUBSTITUTE)
                    : (is_string($value) ? $value : var_export($value, true));
            };

            $this->log->info("请求 {$action} 时间: {$requestTime} 参数: " . $format($request) . " 返回: " . $format($response), ['request_time' => $requestTime]);
        } catch (\Throwable $exception) {
            // 日志故障不能覆盖已经成功的业务结果。
        }
    }

    protected function logExchangeError(string $action, $request, $error, string $requestTime): void
    {
        $format = static function ($value): string {
            return is_array($value)
                ? json_encode($value, 256 | JSON_INVALID_UTF8_SUBSTITUTE)
                : (is_string($value) ? $value : var_export($value, true));
        };

        try {
            $this->log->error("请求 {$action} 时间: {$requestTime} 参数: " . $format($request) . " 异常: " . $format($error), ['request_time' => $requestTime]);
        } catch (\Throwable $exception) {
            // 保留调用方正在处理的原始业务异常。
        }
    }

    abstract public function h5Sign(array $params);
    abstract public function wxSign(array $params);
    abstract public function deductMoney(array $params);
}
