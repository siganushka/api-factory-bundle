# 从 1.2 升级到 1.3

## 事件方法更名

`getAuthenticator()` 更名为 `getName()`，语义为「按认证器类名生成事件名」：

```php
use Siganushka\ApiFactoryBundle\Event\AuthenticationFailureEvent;
use Siganushka\ApiFactoryBundle\Event\AuthenticationSuccessEvent;

// 1.2
$name = AuthenticationSuccessEvent::getAuthenticator(GithubAuthenticator::class);

// 1.3
$name = AuthenticationSuccessEvent::getName(GithubAuthenticator::class);
```

监听器里若用事件名注册（`#[AsEventListener(event: ...)]` 或 `services.yaml` 的 `event:` 参数），把方法名同步替换即可，事件名本身的格式（`<FQCN>.authentication_success` / `.authentication_failure`）未变。

## 安全认证器

- 新增 `state_enabled`（默认 `true`）用于关闭 state 校验；`state_parameter`（默认 `state`）用于自定义参数名
- 各 API 包的授权参数现在可以直接写在防火墙配置里：

  ```yaml
  security:
      firewalls:
          main:
              github:
                  check_path: /login/github
                  success_path: /
                  failure_path: /
                  user_persister: App\Security\UserPersister
                  configuration: siganushka_api_factory.github.configuration.app
                  scope: read:user
                  state_enabled: true
  ```

- 认证器现在会克隆共享的请求对象（`OAuth\Client`、`Miniapp\SessionKey` 等）再注入配置，多个防火墙或多次实例化不会相互影响；若你曾手动调用 `extend()` 修改共享服务，建议同样先 `clone`

## 包别名

- 配置节点别名固定为 `github`、`wechat`、`wxpay`、`alipay`（不再对注册的类名做规范化处理），若之前注册过自定义包，`addPackage()` 的第一个参数将成为配置节点名

## 依赖

- 移除 `composer-runtime-api` 依赖
- `siganushka/api-factory` 升级到 `^1.3`
